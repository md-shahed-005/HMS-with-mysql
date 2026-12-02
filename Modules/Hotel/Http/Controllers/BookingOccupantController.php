<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Http\Requests\BookingOccupantRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingOccupant;
use Modules\Hotel\Services\BookingService;

/**
 * Boarders staying in a booking's rooms. {occupant} is scoped to {booking}.
 */
class BookingOccupantController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function store(BookingOccupantRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.update');

        // one transaction, so a quick-added boarder is not left behind when the room is full
        $occupant = DB::transaction(fn () => $this->bookings->addOccupant($request->bookingRoom(), $request->boarder()));

        return back()->with('status', __('hotel::hotel.occupant_added', ['name' => $occupant->boarder->name]));
    }

    public function destroy(Booking $booking, BookingOccupant $occupant): RedirectResponse
    {
        Gate::authorize('bookings.update');

        $this->bookings->removeOccupant($occupant);

        return back()->with('status', __('hotel::hotel.occupant_removed'));
    }
}
