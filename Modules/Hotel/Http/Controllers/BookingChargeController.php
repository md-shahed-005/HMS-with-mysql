<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Http\Requests\ReturnChargeRequest;
use Modules\Hotel\Http\Requests\StoreItemChargeRequest;
use Modules\Hotel\Http\Requests\StoreManualChargeRequest;
use Modules\Hotel\Http\Requests\VoidChargeRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Services\ChargeService;

/**
 * Add-on lines of a booking's bill. {charge} is scoped to {booking}, which
 * is scoped to the current client.
 */
class BookingChargeController extends Controller
{
    public function __construct(private ChargeService $charges) {}

    public function storeItem(StoreItemChargeRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('charges.create');

        $item = Item::query()->findOrFail($request->integer('item_id'));
        $this->charges->addItem($booking, $item, $request->chargeData(), $request->user());

        return back()->with('status', __('hotel::hotel.charge_added', ['item' => $item->name]));
    }

    public function storeManual(StoreManualChargeRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('charges.create');

        $charge = $this->charges->addManual($booking, $request->chargeData(), $request->user());

        return back()->with('status', __('hotel::hotel.charge_added', ['item' => $charge->description]));
    }

    public function markReturned(ReturnChargeRequest $request, Booking $booking, BookingCharge $charge): RedirectResponse
    {
        Gate::authorize('charges.create');

        $this->charges->markReturned($charge, (string) $request->validated('quantity'), $request->user());

        return back()->with('status', __('hotel::hotel.items_returned'));
    }

    public function void(VoidChargeRequest $request, Booking $booking, BookingCharge $charge): RedirectResponse
    {
        Gate::authorize('charges.void');

        $this->charges->void($charge, $request->validated('void_reason'), $request->user());

        return back()->with('status', __('hotel::hotel.charge_voided'));
    }
}
