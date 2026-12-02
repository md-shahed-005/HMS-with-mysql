<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Http\Requests\CheckOutRequest;
use Modules\Hotel\Http\Requests\MarkLostRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Services\ChargeService;
use Modules\Hotel\Services\CheckOutService;

/** The check-out screen: items still out, the final bill, deposit and cash. */
class CheckOutController extends Controller
{
    public function __construct(private CheckOutService $checkOut, private ChargeService $charges) {}

    public function show(Booking $booking): View|RedirectResponse
    {
        Gate::authorize('bookings.checkout');

        if ($booking->status !== BookingStatus::CheckedIn) {
            return redirect()->route('admin.hotel.bookings.show', $booking)
                ->with('error', __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()]));
        }

        return view('hotel::bookings.check-out', $this->checkOut->preview($booking) + [
            'booking' => $booking->load('primaryBoarder'),
            'currency' => HotelSetting::currencySymbolFor($booking->client_id),
        ]);
    }

    public function store(CheckOutRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('bookings.checkout');

        $invoice = $this->checkOut->complete(
            $booking,
            $request->settlement(),
            $request->user(),
            $request->user()->can('bookings.checkout_with_due'),
        );

        return redirect()->route('admin.hotel.invoices.show', $invoice)->with('status', __('hotel::hotel.checked_out_done', ['number' => $invoice->invoice_no]));
    }

    /** A returnable piece will not come back; optionally bill it as damage. */
    public function markLost(MarkLostRequest $request, Booking $booking, BookingCharge $charge): RedirectResponse
    {
        Gate::authorize('charges.create');

        $this->charges->markLost($charge, (string) $request->validated('quantity'), (string) ($request->validated('damage_amount') ?? '0'), $request->user());

        return back()->with('status', __('hotel::hotel.marked_lost'));
    }
}
