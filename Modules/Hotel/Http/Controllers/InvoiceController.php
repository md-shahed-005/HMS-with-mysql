<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\Hotel\Enums\InvoiceType;
use Modules\Hotel\Http\Controllers\Concerns\RendersHotelDocuments;
use Modules\Hotel\Http\Requests\VoidInvoiceRequest;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Invoice;
use Modules\Hotel\Services\InvoiceService;

/** Interim and final bills: list, print page, PDF and void. */
class InvoiceController extends Controller
{
    use RendersHotelDocuments;

    public function __construct(private ClientContext $context, private InvoiceService $invoices) {}

    public function index(Request $request): View
    {
        Gate::authorize('invoices.view');

        $type = InvoiceType::tryFrom((string) $request->input('type'));

        $invoices = Invoice::query()
            ->with(['booking.primaryBoarder', 'client'])
            ->when($type, fn ($query, InvoiceType $type) => $query->where('type', $type))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($inner) => $inner
                ->where('invoice_no', 'like', '%'.$request->input('q').'%')
                ->orWhereHas('booking', fn ($booking) => $booking->where('booking_no', 'like', '%'.$request->input('q').'%'))))
            ->latest('issued_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('hotel::invoices.index', [
            'invoices' => $invoices,
            'types' => InvoiceType::cases(),
            'currency' => HotelSetting::currencySymbolFor($this->context->scopedClientId()),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('invoices.view');

        return $this->printView('hotel::documents.invoice', $invoice->client_id, ['invoice' => $this->loadForDocument($invoice)]);
    }

    public function pdf(Invoice $invoice): Response
    {
        Gate::authorize('invoices.view');

        return $this->pdfDownload('hotel::documents.invoice', $invoice->client_id, ['invoice' => $this->loadForDocument($invoice)], "{$invoice->invoice_no}.pdf");
    }

    public function void(VoidInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('invoices.void');

        $this->invoices->void($invoice, $request->validated('void_reason'));

        return back()->with('status', __('hotel::hotel.invoice_voided'));
    }

    private function loadForDocument(Invoice $invoice): Invoice
    {
        return $invoice->load(['lines', 'issuer', 'booking.primaryBoarder', 'booking.bookingRooms.room']);
    }
}
