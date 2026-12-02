<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Http\Requests\CancelBookingRequest;
use Modules\Hotel\Http\Requests\CheckInRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Services\BookingService;
use Modules\Hotel\Services\PaymentService;
use Modules\Hotel\Support\Money;

/**
 * Status changes of a booking: check-in (with deposit and advance), cancel
 * and no-show. Check-out has its own controller.
 */
class BookingActionController extends Controller
{
    public function __construct(private BookingService $bookings, private PaymentService $payments) {}

    public function checkIn(CheckInRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.checkin');

        if (Money::compare(Money::add($request->deposit(), $request->advance()), '0') > 0) {
            Gate::authorize('payments.create');
        }

        DB::transaction(function () use ($request, $booking) {
            $this->bookings->checkIn($booking);
            $this->payments->takeUpfront($booking, $request->deposit(), $request->advance(), $request->user());
        });

        return back()->with('status', __('hotel::hotel.checked_in_done'));
    }

    public function cancel(CancelBookingRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.cancel');

        $this->bookings->cancel($booking, $request->validated('cancel_reason'));

        return back()->with('status', __('hotel::hotel.cancelled_done'));
    }

    public function noShow(Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.cancel');

        $this->bookings->markNoShow($booking);

        return back()->with('status', __('hotel::hotel.no_show_done'));
    }
}
