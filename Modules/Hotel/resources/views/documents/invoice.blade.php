@php
    $money = fn ($amount) => $currency.number_format((float) $amount, 2);
    $booking = $invoice->booking;
@endphp

<x-hotel::document-layout :client="$client" :setting="$setting" :for-pdf="$forPdf" :title="$invoice->type->label().' '.$invoice->invoice_no">
    <x-slot:toolbar>
        <button type="button" class="primary" onclick="window.print()">{{ __('hotel::hotel.print') }}</button>
        <a href="{{ route('admin.hotel.invoices.pdf', $invoice) }}">PDF</a>
        <a href="{{ route('admin.hotel.bookings.show', $invoice->booking_id) }}">{{ __('hotel::hotel.booking') }} {{ $booking?->booking_no }}</a>
        @can('invoices.void')
            @unless ($invoice->isVoided())
                <form method="POST" action="{{ route('admin.hotel.invoices.void', $invoice) }}" style="display:flex; gap:6px; margin-left:auto">
                    @csrf
                    <input type="text" name="void_reason" required maxlength="255" placeholder="{{ __('hotel::hotel.void_reason') }}" style="font-size:12px; padding:6px; border:1px solid #cbd5e1; border-radius:8px">
                    <button type="submit">{{ __('hotel::hotel.void') }}</button>
                </form>
            @endunless
        @endcan
    </x-slot:toolbar>

    <table style="width:100%">
        <tr>
            <td style="vertical-align:top">
                <div class="muted">{{ __('hotel::hotel.bill_to') }}</div>
                <div style="font-weight:bold; font-size:13px">{{ $booking?->primaryBoarder?->name }}</div>
                <div>{{ $booking?->primaryBoarder?->phone }} · {{ $booking?->primaryBoarder?->code }}</div>
            </td>
            <td style="vertical-align:top; text-align:right">
                <div><span class="muted">{{ __('hotel::hotel.bill_no') }}:</span> {{ $invoice->invoice_no }}</div>
                <div><span class="muted">{{ __('hotel::hotel.booking_no') }}:</span> {{ $booking?->booking_no }}</div>
                <div><span class="muted">{{ __('hotel::hotel.stay') }}:</span> {{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</div>
                <div><span class="muted">{{ __('hotel::hotel.issued') }}:</span> {{ $invoice->issued_at->format('d M Y H:i') }}</div>
            </td>
        </tr>
    </table>

    @if ($invoice->isVoided())
        <p><span class="stamp">{{ __('hotel::hotel.voided') }}</span> {{ $invoice->void_reason }}</p>
    @endif

    <table class="lines">
        <thead>
            <tr>
                <th>{{ __('hotel::hotel.description') }}</th>
                <th class="num">{{ __('hotel::hotel.qty') }}</th>
                <th class="num">{{ __('hotel::hotel.unit_price') }}</th>
                <th class="num">{{ __('hotel::hotel.discount') }}</th>
                <th class="num">{{ __('hotel::hotel.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td>{{ $line->description }}</td>
                    <td class="num">{{ $line->quantity + 0 }}</td>
                    <td class="num">{{ number_format((float) $line->unit_price, 2) }}</td>
                    <td class="num">{{ (float) $line->discount > 0 ? number_format((float) $line->discount, 2) : '' }}</td>
                    <td class="num">{{ number_format((float) $line->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('hotel::hotel.room_rent') }}</td><td class="num">{{ $money($invoice->room_total) }}</td></tr>
        <tr><td>{{ __('hotel::hotel.charges') }}</td><td class="num">{{ $money($invoice->charges_total) }}</td></tr>
        @if ((float) $invoice->discount > 0)
            <tr><td>{{ __('hotel::hotel.bill_discount') }}</td><td class="num">−{{ $money($invoice->discount) }}</td></tr>
        @endif
        @if ((float) $invoice->service_charge > 0)
            <tr><td>{{ __('hotel::hotel.service_charge_with_rate', ['rate' => $invoice->service_charge_percent + 0]) }}</td><td class="num">{{ $money($invoice->service_charge) }}</td></tr>
        @endif
        @if ((float) $invoice->vat > 0)
            <tr><td>{{ __('hotel::hotel.vat_with_rate', ['rate' => $invoice->vat_percent + 0]) }}</td><td class="num">{{ $money($invoice->vat) }}</td></tr>
        @endif
        <tr class="grand"><td>{{ __('hotel::hotel.total') }}</td><td class="num">{{ $money($invoice->total) }}</td></tr>
        <tr><td>{{ __('hotel::hotel.paid') }}</td><td class="num">{{ $money($invoice->paid_to_date) }}</td></tr>
        <tr><td><strong>{{ (float) $invoice->balance < 0 ? __('hotel::hotel.to_give_back') : __('hotel::hotel.balance_due') }}</strong></td><td class="num"><strong>{{ $currency }}{{ number_format(abs((float) $invoice->balance), 2) }}</strong></td></tr>
        @if ((float) $invoice->deposit_held > 0)
            <tr><td class="muted">{{ __('hotel::hotel.deposit_held') }}</td><td class="num muted">{{ $money($invoice->deposit_held) }}</td></tr>
        @endif
    </table>

    <p class="muted" style="margin-top:24px">{{ __('hotel::hotel.issued_by') }}: {{ $invoice->issuer?->name ?? '—' }}</p>
</x-hotel::document-layout>
