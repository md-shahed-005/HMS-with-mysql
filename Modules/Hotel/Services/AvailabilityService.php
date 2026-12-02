<?php

namespace Modules\Hotel\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Room;

/**
 * Works out which rooms are free. Nothing is stored: a room is free for a
 * span when it is active and no room span of a reserved or checked-in
 * booking overlaps it.
 *
 * Spans are [start, end): the end date is the day the room is given back and
 * may be another booking's start date. A missing end means "open", so an
 * open stay blocks its room from its start onwards.
 */
class AvailabilityService
{
    /**
     * Room spans of reserved / checked-in bookings that overlap [start, end).
     *
     * @param  list<int>  $ignoreBookingRoomIds  Spans being changed, which must not block themselves
     */
    public function overlappingSpans(CarbonInterface $start, ?CarbonInterface $end, array $ignoreBookingRoomIds = []): Builder
    {
        return BookingRoom::query()
            ->withoutGlobalScopes()
            ->whereHas('booking', fn (Builder $booking) => $booking->withoutGlobalScopes()->whereNull('deleted_at')->whereIn('status', BookingStatus::roomHoldingValues()))
            ->when($end !== null, fn (Builder $query) => $query->whereDate('start_date', '<', $end))
            ->where(fn (Builder $query) => $query->whereNull('end_date')->orWhereDate('end_date', '>', $start))
            ->when($ignoreBookingRoomIds !== [], fn (Builder $query) => $query->whereKeyNot($ignoreBookingRoomIds));
    }

    /**
     * @param  list<int>  $ignoreBookingRoomIds
     */
    public function isFree(Room $room, CarbonInterface $start, ?CarbonInterface $end, array $ignoreBookingRoomIds = []): bool
    {
        return $room->status === RoomStatus::Active
            && ! $this->overlappingSpans($start, $end, $ignoreBookingRoomIds)->where('room_id', $room->id)->exists();
    }

    /**
     * Active rooms of the current client that are free for the whole span.
     *
     * @return Collection<int, Room>
     */
    public function freeRooms(CarbonInterface $start, ?CarbonInterface $end): Collection
    {
        return Room::query()
            ->with('roomType')
            ->where('status', RoomStatus::Active)
            ->whereNotIn('id', $this->overlappingSpans($start, $end)->select('room_id'))
            ->orderBy('block')
            ->orderBy('floor')
            ->orderBy('room_number')
            ->get();
    }

    /**
     * The room span that holds each room on one date, keyed by room id.
     *
     * @param  list<int>  $roomIds
     * @return \Illuminate\Support\Collection<int, BookingRoom>
     */
    public function spansOn(CarbonInterface $date, array $roomIds): \Illuminate\Support\Collection
    {
        return $this->overlappingSpans($date, $date->copy()->addDay())
            ->whereIn('room_id', $roomIds)
            ->with(['booking' => fn ($booking) => $booking->withoutGlobalScopes()->with('primaryBoarder'), 'activeOccupants.boarder'])
            ->get()
            ->keyBy('room_id');
    }
}
