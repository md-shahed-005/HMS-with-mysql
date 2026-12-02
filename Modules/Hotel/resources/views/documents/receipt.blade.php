<x-hotel::document-layout :client="$client" :setting="$setting" :for-pdf="$forPdf" :title="__('hotel::hotel.receipt').' '.$payment->receipt_no">
    <x-slot:toolbar>
        <button type="button" class="primary" onclick="window.print()">{{ __('hotel::hotel.print') }}</button>
        <a href="{{ route('admin.hotel.payments.receipt-pdf', $payment) }}">PDF</a>
        <a href="{{ route('admin.hotel.bookings.show', $payment->booking_id) }}">{{ __('hotel::hotel.booking') }} {{ $payment->booking?->booking_no }}</a>
    </x-slot:toolbar>

    <table class="lines">
        <tr><td class="muted" style="width:35%">{{ __('hotel::hotel.receipt') }}</td><td><strong>{{ $payment->receipt_no }}</strong></td></tr>
        <tr><td class="muted">{{ __('hotel::hotel.date') }}</td><td>{{ $payment->paid_at->format('d M Y H:i') }}</td></tr>
        <tr><td class="muted">{{ $payment->type->isOutgoing() ? __('hotel::hotel.paid_to') : __('hotel::hotel.received_from') }}</td><td>{{ $payment->boarder?->name }} ({{ $payment->boarder?->phone }})</td></tr>
        <tr><td class="muted">{{ __('hotel::hotel.booking_no') }}</td><td>{{ $payment->booking?->booking_no }}</td></tr>
        <tr><td class="muted">{{ __('hotel::hotel.type') }}</td><td>{{ $payment->type->label() }}</td></tr>
        <tr><td class="muted">{{ __('hotel::hotel.method') }}</td><td>{{ $payment->method->label() }} @if ($payment->reference_no) · {{ $payment->reference_no }} @endif</td></tr>
        @if ($payment->notes)
            <tr><td class="muted">{{ __('hotel::hotel.notes') }}</td><td>{{ $payment->notes }}</td></tr>
        @endif
        <tr><td class="muted">{{ __('hotel::hotel.amount') }}</td><td style="font-size:18px; font-weight:bold">{{ $currency }}{{ number_format((float) $payment->amount, 2) }}</td></tr>
    </table>

    <table style="width:100%; margin-top:48px">
        <tr>
            <td class="muted">{{ __('hotel::hotel.received_by') }}: {{ $payment->receiver?->name ?? '—' }}</td>
            <td style="text-align:right" class="muted">______________________<br>{{ __('hotel::hotel.signature') }}</td>
        </tr>
    </table>
</x-hotel::document-layout>
