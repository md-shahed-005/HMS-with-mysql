<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Http\Controllers\Concerns\RendersHotelDocuments;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Support\Money;

/** Every payment and refund, with printable receipts. */
class PaymentController extends Controller
{
    use RendersHotelDocuments;

    public function __construct(private ClientContext $context) {}

    public function index(Request $request): View
    {
        Gate::authorize('payments.view');

        $from = $this->dateInput($request, 'from');
        $to = $this->dateInput($request, 'to');
        $type = PaymentType::tryFrom((string) $request->input('type'));

        $query = Payment::query()
            ->when($from, fn ($query, CarbonImmutable $date) => $query->where('paid_at', '>=', $date->startOfDay()))
            ->when($to, fn ($query, CarbonImmutable $date) => $query->where('paid_at', '<=', $date->endOfDay()))
            ->when($type, fn ($query, PaymentType $type) => $query->where('type', $type))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($inner) => $inner
                ->where('receipt_no', 'like', '%'.$request->input('q').'%')
                ->orWhereHas('booking', fn ($booking) => $booking->where('booking_no', 'like', '%'.$request->input('q').'%'))));

        $totals = (clone $query)->get(['type', 'amount']);
        $moneyIn = Money::add(...$totals->reject(fn (Payment $payment) => $payment->type->isOutgoing())->pluck('amount')->all());
        $moneyOut = Money::add(...$totals->filter(fn (Payment $payment) => $payment->type->isOutgoing())->pluck('amount')->all());

        return view('hotel::payments.index', [
            'payments' => $query->with(['booking', 'boarder', 'receiver', 'client'])->latest('paid_at')->latest('id')->paginate(25)->withQueryString(),
            'types' => PaymentType::cases(),
            'moneyIn' => $moneyIn,
            'moneyOut' => $moneyOut,
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function receipt(Payment $payment): View
    {
        Gate::authorize('payments.view');

        return $this->printView('hotel::documents.receipt', $payment->client_id, ['payment' => $payment->load(['booking', 'boarder', 'receiver'])]);
    }

    public function receiptPdf(Payment $payment): Response
    {
        Gate::authorize('payments.view');

        return $this->pdfDownload('hotel::documents.receipt', $payment->client_id, ['payment' => $payment->load(['booking', 'boarder', 'receiver'])], "{$payment->receipt_no}.pdf");
    }

    private function dateInput(Request $request, string $key): ?CarbonImmutable
    {
        $value = $request->input($key);

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? CarbonImmutable::parse($value) : null;
    }
}
