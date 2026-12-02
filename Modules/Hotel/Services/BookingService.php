<?php

namespace Modules\Hotel\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Enums\BookingSource;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Enums\SmsEvent;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingOccupant;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\Sms\HotelSms;

/**
 * Every change to a booking's rooms, occupants, dates and status.
 *
 * Changes that take rooms run in a transaction with the room rows locked and
 * check availability again before saving, so two desks can never book the
 * same room for the same night. Rule failures throw a ValidationException,
 * which the controllers turn into form errors.
 */
class BookingService
{
    public function __construct(
        private AvailabilityService $availability,
        private StayCalculator $stay,
        private SequenceGenerator $sequences,
        private HotelSms $sms,
    ) {}

    /**
     * Create a reservation, or a walk-in that is checked in at once.
     *
     * @param  array{check_in_date: CarbonImmutable, check_out_date: ?CarbonImmutable, room_ids: list<int>, source?: ?BookingSource, notes?: ?string, check_in_now?: bool}  $data
     */
    public function create(int $clientId, Boarder $primaryBoarder, array $data, ?User $user = null): Booking
    {
        $start = $data['check_in_date'];
        $end = $data['check_out_date'];
        $checkInNow = $data['check_in_now'] ?? false;
        $today = $this->stay->today($clientId);

        if ($checkInNow && ! $start->equalTo($today)) {
            $this->fail('check_in_date', __('hotel::hotel.walk_in_must_start_today'));
        }

        return DB::transaction(function () use ($clientId, $primaryBoarder, $data, $start, $end, $checkInNow, $user) {
            $rooms = $this->lockRooms($clientId, $data['room_ids']);
            $this->ensureRoomsFree($rooms, $start, $end);

            $setting = HotelSetting::forClient($clientId);

            $booking = new Booking([
                'primary_boarder_id' => $primaryBoarder->id,
                'check_in_date' => $start,
                'check_out_date' => $end,
                'source' => $data['source'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
            $booking->client_id = $clientId;
            $booking->booking_no = $this->sequences->next('booking', $clientId);
            $booking->status = BookingStatus::Reserved;
            $booking->vat_percent = $setting->vat_enabled ? $setting->vat_percent : 0;
            $booking->service_charge_percent = $setting->service_charge_enabled ? $setting->service_charge_percent : 0;
            $booking->vat_on_service_charge = $setting->vat_on_service_charge;
            $booking->created_by = $user?->id;
            $booking->save();

            $bookingRooms = $rooms->map(fn (Room $room) => $this->openSpan($booking, $room, $start, $end));
            $this->placeOccupant($bookingRooms->first(), $primaryBoarder, $start, isPrimary: true);

            if ($checkInNow) {
                $this->markCheckedIn($booking);
            }

            $this->sms->forBooking($booking, $checkInNow ? SmsEvent::CheckedIn : SmsEvent::BookingConfirmed);

            return $booking;
        });
    }

    /** Check a reserved booking in. Needs at least one occupant. */
    public function checkIn(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = $this->lockBooking($booking);
            $this->ensureStatus($booking, [BookingStatus::Reserved]);

            $today = $this->stay->today($booking->client_id);

            // a guest may arrive the morning before (an early check-in charge is the staff's call)
            if ($today->lessThan($booking->check_in_date->subDay())) {
                $this->fail('booking', __('hotel::hotel.too_early_to_check_in', ['date' => $booking->check_in_date->format('d M Y')]));
            }

            if ($booking->check_out_date !== null && ! $today->lessThan($booking->check_out_date)) {
                $this->fail('booking', __('hotel::hotel.stay_already_over'));
            }

            if (! $booking->occupants()->whereNull('end_date')->exists()) {
                $this->fail('booking', __('hotel::hotel.check_in_needs_occupant'));
            }

            $this->markCheckedIn($booking);
            $this->sms->forBooking($booking, SmsEvent::CheckedIn);

            return $booking;
        });
    }

    /** Add another room to an open booking, from the given date to the booking's check-out. */
    public function addRoom(Booking $booking, Room $room, CarbonImmutable $start): BookingRoom
    {
        return DB::transaction(function () use ($booking, $room, $start) {
            $booking = $this->lockBooking($booking);
            $this->ensureStatus($booking, BookingStatus::roomHolding());

            if ($start->lessThan($booking->check_in_date) || ($booking->check_out_date && ! $start->lessThan($booking->check_out_date))) {
                $this->fail('start_date', __('hotel::hotel.start_outside_stay'));
            }

            if ($booking->activeBookingRooms()->where('room_id', $room->id)->exists()) {
                $this->fail('room_id', __('hotel::hotel.room_already_in_booking'));
            }

            $rooms = $this->lockRooms($booking->client_id, [$room->id]);
            $this->ensureRoomsFree($rooms, $start, $booking->check_out_date);

            return $this->openSpan($booking, $rooms->first(), $start, $booking->check_out_date);
        });
    }

    /**
     * Move a booking room's occupants to another room.
     *
     * Before check-in, or on the day the span started, the span simply
     * changes room. Later, the old span ends today and a new span opens
     * today at the new room's rate, so each part keeps its own rent.
     */
    public function transfer(BookingRoom $bookingRoom, Room $newRoom): BookingRoom
    {
        return DB::transaction(function () use ($bookingRoom, $newRoom) {
            $booking = $this->lockBooking($bookingRoom->booking);
            $this->ensureStatus($booking, BookingStatus::roomHolding());
            $bookingRoom = BookingRoom::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($bookingRoom->id);

            if ($bookingRoom->isReleased()) {
                $this->fail('room_id', __('hotel::hotel.span_already_closed'));
            }

            if ($newRoom->id === $bookingRoom->room_id) {
                $this->fail('room_id', __('hotel::hotel.same_room'));
            }

            $today = $this->stay->today($booking->client_id);
            $moveDate = $booking->status === BookingStatus::CheckedIn && $today->greaterThan($bookingRoom->start_date)
                ? $today
                : $bookingRoom->start_date;

            if ($bookingRoom->end_date !== null && ! $moveDate->lessThan($bookingRoom->end_date)) {
                $this->fail('room_id', __('hotel::hotel.stay_already_over'));
            }

            $rooms = $this->lockRooms($booking->client_id, [$newRoom->id]);
            $this->ensureRoomsFree($rooms, $moveDate, $bookingRoom->end_date, [$bookingRoom->id]);
            $newRoom = $rooms->first();

            $occupants = $bookingRoom->activeOccupants()->get();
            $this->ensureCapacity($newRoom, $occupants->count());

            if ($moveDate->equalTo($bookingRoom->start_date)) {
                $bookingRoom->forceFill(['room_id' => $newRoom->id, 'daily_rate' => $newRoom->effectiveDailyRate()])->save();

                return $bookingRoom;
            }

            $newSpan = $this->openSpan($booking, $newRoom, $moveDate, $bookingRoom->end_date);
            $bookingRoom->forceFill(['end_date' => $moveDate, 'released_at' => now()])->save();

            foreach ($occupants as $occupant) {
                $occupant->forceFill(['end_date' => $moveDate])->save();
                $this->placeOccupant($newSpan, $occupant->boarder, $moveDate, $occupant->is_primary);
            }

            return $newSpan;
        });
    }

    /** Take a room off a reserved booking. The booking keeps at least one room. */
    public function removeRoom(BookingRoom $bookingRoom): void
    {
        DB::transaction(function () use ($bookingRoom) {
            $booking = $this->lockBooking($bookingRoom->booking);
            $this->ensureStatus($booking, [BookingStatus::Reserved]);

            if ($booking->activeBookingRooms()->count() <= 1) {
                $this->fail('booking', __('hotel::hotel.booking_needs_a_room'));
            }

            $bookingRoom->occupants()->delete();
            $bookingRoom->delete();
        });
    }

    /** Put a boarder in a booking room. */
    public function addOccupant(BookingRoom $bookingRoom, Boarder $boarder): BookingOccupant
    {
        return DB::transaction(function () use ($bookingRoom, $boarder) {
            $booking = $this->lockBooking($bookingRoom->booking);
            $this->ensureStatus($booking, BookingStatus::roomHolding());

            if ($bookingRoom->isReleased()) {
                $this->fail('booking_room_id', __('hotel::hotel.span_already_closed'));
            }

            if ($bookingRoom->activeOccupants()->where('boarder_id', $boarder->id)->exists()) {
                $this->fail('boarder_id', __('hotel::hotel.already_in_room'));
            }

            $room = $this->lockRooms($booking->client_id, [$bookingRoom->room_id], requireActive: false)->first();
            $this->ensureCapacity($room, $bookingRoom->activeOccupants()->count() + 1);

            $start = $booking->status === BookingStatus::CheckedIn
                ? $this->stay->today($booking->client_id)->max($bookingRoom->start_date)
                : $bookingRoom->start_date;

            return $this->placeOccupant($bookingRoom, $boarder, $start);
        });
    }

    /**
     * Take a boarder out of a room. Before check-in the row is deleted; after
     * check-in their stay ends today. A checked-in booking keeps one occupant.
     */
    public function removeOccupant(BookingOccupant $occupant): void
    {
        DB::transaction(function () use ($occupant) {
            $booking = $this->lockBooking($occupant->booking);
            $this->ensureStatus($booking, BookingStatus::roomHolding());

            if ($occupant->end_date !== null) {
                $this->fail('occupant', __('hotel::hotel.occupant_already_left'));
            }

            if ($booking->status === BookingStatus::Reserved) {
                $occupant->delete();

                return;
            }

            if ($booking->occupants()->whereNull('end_date')->count() <= 1) {
                $this->fail('occupant', __('hotel::hotel.checked_in_needs_occupant'));
            }

            $today = $this->stay->today($booking->client_id);
            $occupant->forceFill(['end_date' => $today->max($occupant->start_date)])->save();
        });
    }

    /**
     * Change the planned dates. The check-in date only moves before check-in.
     * Open room spans follow the new dates and are checked for clashes again.
     */
    public function changeDates(Booking $booking, CarbonImmutable $start, ?CarbonImmutable $end): Booking
    {
        return DB::transaction(function () use ($booking, $start, $end) {
            $booking = $this->lockBooking($booking);
            $this->ensureStatus($booking, BookingStatus::roomHolding());

            if ($booking->status === BookingStatus::CheckedIn && ! $start->equalTo($booking->check_in_date)) {
                $this->fail('check_in_date', __('hotel::hotel.check_in_date_fixed'));
            }

            $spans = $booking->activeBookingRooms()->get();
            $rooms = $this->lockRooms($booking->client_id, $spans->pluck('room_id')->all(), requireActive: false);

            foreach ($spans as $span) {
                // spans that began with the stay move with it; rooms added later keep their own start
                $spanStart = $span->start_date->equalTo($booking->check_in_date) ? $start : $span->start_date;
                $roomNumber = $rooms->firstWhere('id', $span->room_id)->room_number;

                if ($end !== null && ! $spanStart->lessThan($end)) {
                    $this->fail('check_out_date', __('hotel::hotel.check_out_before_room_start', ['room' => $roomNumber]));
                }

                // the room's own status does not matter here: the guest already holds it
                if ($this->availability->overlappingSpans($spanStart, $end, [$span->id])->where('room_id', $span->room_id)->exists()) {
                    $this->fail('check_out_date', __('hotel::hotel.room_taken', ['room' => $roomNumber]));
                }

                $span->forceFill(['start_date' => $spanStart, 'end_date' => $end])->save();
                $span->occupants()->whereNull('end_date')->whereDate('start_date', '<', $spanStart)->update(['start_date' => $spanStart]);
            }

            $booking->forceFill(['check_in_date' => $start, 'check_out_date' => $end])->save();

            return $booking;
        });
    }

    public function cancel(Booking $booking, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $reason) {
            $booking = $this->lockBooking($booking);
            $this->ensureStatus($booking, [BookingStatus::Reserved]);

            $booking->forceFill(['status' => BookingStatus::Cancelled, 'cancel_reason' => $reason])->save();

            return $booking;
        });
    }

    /** The guest never came. Only once the check-in date has arrived. */
    public function markNoShow(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            $booking = $this->lockBooking($booking);
            $this->ensureStatus($booking, [BookingStatus::Reserved]);

            if ($this->stay->today($booking->client_id)->lessThan($booking->check_in_date)) {
                $this->fail('booking', __('hotel::hotel.no_show_too_early'));
            }

            $booking->forceFill(['status' => BookingStatus::NoShow])->save();

            return $booking;
        });
    }

    /** Staff change the copied daily rate or the number of days billed for one span. */
    public function overrideRent(BookingRoom $bookingRoom, string $dailyRate, ?int $billedDays): BookingRoom
    {
        $this->ensureStatus($bookingRoom->booking, BookingStatus::roomHolding());

        $bookingRoom->forceFill(['daily_rate' => $dailyRate, 'billed_days_override' => $billedDays])->save();

        return $bookingRoom;
    }

    /** True when the room has a reserved or checked-in booking now or later. */
    public function roomHasCurrentOrFutureBookings(Room $room): bool
    {
        return $this->availability
            ->overlappingSpans($this->stay->today($room->client_id), null)
            ->where('room_id', $room->id)
            ->exists();
    }

    /** True when the boarder is the payer or an occupant of a reserved or checked-in booking. */
    public function boarderHasOpenBookings(Boarder $boarder): bool
    {
        return Booking::query()->withoutGlobalScopes()->holdingRooms()->whereNull('deleted_at')
            ->where(fn ($query) => $query
                ->where('primary_boarder_id', $boarder->id)
                ->orWhereHas('occupants', fn ($occupants) => $occupants->withoutGlobalScopes()->where('boarder_id', $boarder->id)->whereNull('end_date')))
            ->exists();
    }

    private function markCheckedIn(Booking $booking): void
    {
        $booking->forceFill(['status' => BookingStatus::CheckedIn, 'checked_in_at' => now()])->save();
    }

    private function openSpan(Booking $booking, Room $room, CarbonImmutable $start, ?CarbonImmutable $end): BookingRoom
    {
        $span = new BookingRoom([
            'room_id' => $room->id,
            'start_date' => $start,
            'end_date' => $end,
            'daily_rate' => $room->effectiveDailyRate(),
        ]);
        $span->client_id = $booking->client_id;
        $span->booking_id = $booking->id;
        $span->save();

        return $span;
    }

    private function placeOccupant(BookingRoom $bookingRoom, Boarder $boarder, CarbonImmutable $start, bool $isPrimary = false): BookingOccupant
    {
        $occupant = new BookingOccupant(['boarder_id' => $boarder->id, 'start_date' => $start, 'is_primary' => $isPrimary]);
        $occupant->client_id = $bookingRoom->client_id;
        $occupant->booking_id = $bookingRoom->booking_id;
        $occupant->booking_room_id = $bookingRoom->id;
        $occupant->save();

        return $occupant;
    }

    /**
     * Lock the client's room rows (in id order, so two desks never deadlock).
     *
     * @param  list<int>  $roomIds
     * @return Collection<int, Room>
     */
    private function lockRooms(int $clientId, array $roomIds, bool $requireActive = true): Collection
    {
        $rooms = Room::query()->withoutGlobalScopes()
            ->with('roomType')
            ->where('client_id', $clientId)
            ->whereNull('deleted_at')
            ->whereKey($roomIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($rooms->count() !== count(array_unique($roomIds))) {
            $this->fail('room_ids', __('hotel::hotel.room_not_found'));
        }

        if ($requireActive && ($inactive = $rooms->first(fn (Room $room) => $room->status !== RoomStatus::Active))) {
            $this->fail('room_ids', __('hotel::hotel.room_not_active', ['room' => $inactive->room_number]));
        }

        // keep the order the rooms were picked in (the first one gets the primary boarder)
        return collect($roomIds)->unique()->map(fn (int $id) => $rooms->firstWhere('id', $id))->values();
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @param  list<int>  $ignoreBookingRoomIds
     */
    private function ensureRoomsFree(Collection $rooms, CarbonImmutable $start, ?CarbonImmutable $end, array $ignoreBookingRoomIds = []): void
    {
        foreach ($rooms as $room) {
            if (! $this->availability->isFree($room, $start, $end, $ignoreBookingRoomIds)) {
                $this->fail('room_ids', __('hotel::hotel.room_taken', ['room' => $room->room_number]));
            }
        }
    }

    private function ensureCapacity(Room $room, int $occupantCount): void
    {
        if ($occupantCount > $room->capacity) {
            $this->fail('boarder_id', __('hotel::hotel.room_full', ['room' => $room->room_number, 'capacity' => $room->capacity]));
        }
    }

    /** @param list<BookingStatus> $allowed */
    private function ensureStatus(Booking $booking, array $allowed): void
    {
        if (! in_array($booking->status, $allowed, true)) {
            $this->fail('booking', __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()]));
        }
    }

    private function lockBooking(Booking $booking): Booking
    {
        return Booking::query()->withoutGlobalScopes()->lockForUpdate()->findOrFail($booking->id);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
