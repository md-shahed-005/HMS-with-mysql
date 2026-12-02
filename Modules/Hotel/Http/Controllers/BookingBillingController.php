<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Hotel\Http\Requests\BookingDiscountRequest;
use Modules\Hotel\Http\Requests\StorePaymentRequest;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Services\FolioCalculator;
use Modules\Hotel\Services\InvoiceService;
use Modules\Hotel\Services\PaymentService;
use Modules\Hotel\Support\Money;

/**
 * Money on a booking's running bill: payments and refunds, the whole-bill
 * discount, and interim bills.
 */
class BookingBillingController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private InvoiceService $invoices,
        private FolioCalculator $folio,
    ) {}

    public function storePayment(StorePaymentRequest $request, Booking $booking): RedirectResponse
    {
        $type = $request->paymentType();
        Gate::authorize($type->isOutgoing() ? 'payments.refund' : 'payments.create');

        $payment = $this->payments->record(
            $booking,
            $type,
            (string) $request->validated('amount'),
            $request->paymentMethod(),
            $request->safe()->only(['reference_no', 'notes']),
            $request->user(),
        );

        return back()->with('status', __('hotel::hotel.payment_recorded', ['receipt' => $payment->receipt_no]));
    }

    public function updateDiscount(BookingDiscountRequest $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('charges.discount');

        if (! $booking->status->holdsRooms()) {
            throw ValidationException::withMessages(['discount' => __('hotel::hotel.not_allowed_in_status', ['status' => $booking->status->label()])]);
        }

        $discount = (string) $request->validated('discount');
        $folio = $this->folio->calculate($booking);

        if (Money::compare($discount, Money::add($folio->roomTotal, $folio->chargesTotal)) > 0) {
            throw ValidationException::withMessages(['discount' => __('hotel::hotel.discount_too_big')]);
        }

        $booking->forceFill(['discount' => Money::round($discount)])->save();

        return back()->with('status', __('admin.saved'));
    }

    public function storeInterimInvoice(Booking $booking): RedirectResponse
    {
        Gate::authorize('invoices.create');

        $invoice = $this->invoices->interim($booking, request()->user());

        return redirect()->route('admin.hotel.invoices.show', $invoice)->with('status', __('hotel::hotel.invoice_issued', ['number' => $invoice->invoice_no]));
    }
}
