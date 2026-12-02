<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Http\Requests\AddBookingRoomRequest;
use Modules\Hotel\Http\Requests\BookingRoomRateRequest;
use Modules\Hotel\Http\Requests\TransferRoomRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\BookingService;

/**
 * Rooms of a booking: add, transfer, remove (before check-in) and rent override.
 * {bookingRoom} is scoped to {booking}, which is scoped to the current client.
 */
class BookingRoomController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function store(AddBookingRoomRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.update');

        $room = Room::query()->findOrFail($request->integer('room_id'));
        $this->bookings->addRoom($booking, $room, $request->startDate());

        return back()->with('status', __('hotel::hotel.room_added', ['room' => $room->room_number]));
    }

    public function transfer(TransferRoomRequest $request, Booking $booking, BookingRoom $bookingRoom): RedirectResponse
    {
        Gate::authorize('bookings.update');

        $room = Room::query()->findOrFail($request->integer('room_id'));
        $this->bookings->transfer($bookingRoom, $room);

        return back()->with('status', __('hotel::hotel.transferred_to', ['room' => $room->room_number]));
    }

    public function destroy(Booking $booking, BookingRoom $bookingRoom): RedirectResponse
    {
        Gate::authorize('bookings.update');

        $this->bookings->removeRoom($bookingRoom);

        return back()->with('status', __('admin.deleted'));
    }

    public function updateRate(BookingRoomRateRequest $request, Booking $booking, BookingRoom $bookingRoom): RedirectResponse
    {
        Gate::authorize('bookings.override_rent');

        $this->bookings->overrideRent(
            $bookingRoom,
            (string) $request->validated('daily_rate'),
            $request->filled('billed_days_override') ? $request->integer('billed_days_override') : null,
        );

        return back()->with('status', __('admin.saved'));
    }
}
