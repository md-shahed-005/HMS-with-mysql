{{-- Payments and bills of a booking, with the payment form. Expects: $booking (payments, invoices loaded), $paymentTypes, $paymentMethods, $currency, $folio. --}}
@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $canTake = auth()->user()->can('payments.create');
    $canRefund = auth()->user()->can('payments.refund');
    $allowedTypes = collect($paymentTypes)->filter(fn ($type) => $type->isOutgoing() ? $canRefund : $canTake);
    $suggested = $folio->owesMoney() ? $folio->balance : '';
@endphp

<div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.payments') }}</h3>
        <span class="text-xs text-slate-500">{{ __('hotel::hotel.cash_in_hand') }}: <span class="font-bold text-slate-800">{{ $currency }}{{ number_format((float) $folio->cashInHand, 2) }}</span></span>
    </div>

    <table class="min-w-full text-left text-sm divide-y divide-slate-100">
        <tbody class="divide-y divide-slate-100">
            @forelse ($booking->payments as $payment)
                <tr>
                    <td class="py-2.5 pl-5 pr-3">
                        <div class="font-semibold text-slate-900">{{ $payment->type->label() }} <span class="text-2xs font-normal text-slate-400">{{ $payment->method->label() }}</span></div>
                        <div class="text-2xs text-slate-400">{{ $payment->receipt_no }} · {{ $payment->paid_at->format('d M Y H:i') }} · {{ $payment->receiver?->name }}</div>
                    </td>
                    <td class="px-3 py-2.5 text-right font-bold {{ $payment->type->isOutgoing() ? 'text-rose-600' : 'text-emerald-700' }}">
                        {{ $payment->type->isOutgoing() ? '−' : '+' }}{{ $currency }}{{ number_format((float) $payment->amount, 2) }}
                    </td>
                    <td class="py-2.5 pl-3 pr-5 text-right whitespace-nowrap">
                        <a href="{{ route('admin.hotel.payments.receipt', $payment) }}" target="_blank" class="text-2xs font-semibold text-brand-700 hover:underline">{{ __('hotel::hotel.receipt') }}</a>
                    </td>
                </tr>
            @empty
                <tr><td class="py-5 text-center text-xs text-slate-400">{{ __('hotel::hotel.no_payments') }}</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($allowedTypes->isNotEmpty())
        <form method="POST" action="{{ route('admin.hotel.bookings.payments.store', $booking) }}" class="border-t border-slate-100 p-5 grid grid-cols-2 md:grid-cols-5 gap-3 items-end">
            @csrf
            <div>
                <x-input-label for="payment_type" :value="__('hotel::hotel.type')" />
                <select id="payment_type" name="type" class="{{ $inputClass }}">
                    @foreach ($allowedTypes as $paymentType)
                        <option value="{{ $paymentType->value }}" @selected(old('type', $booking->status->value === 'reserved' ? 'advance' : 'payment') === $paymentType->value)>{{ $paymentType->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="payment_amount" :value="__('hotel::hotel.amount')" />
                <input id="payment_amount" type="number" name="amount" min="0.01" step="0.01" required value="{{ old('amount', $suggested) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <x-input-label for="payment_method" :value="__('hotel::hotel.method')" />
                <select id="payment_method" name="method" class="{{ $inputClass }}">
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}">{{ $method->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="payment_notes" :value="__('hotel::hotel.notes')" />
                <input id="payment_notes" type="text" name="notes" maxlength="255" value="{{ old('notes') }}" class="{{ $inputClass }}">
            </div>
            <div>
                <button type="submit" class="w-full px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold">{{ __('hotel::hotel.record_payment') }}</button>
            </div>
            <div class="col-span-2 md:col-span-5">
                <x-input-error :messages="array_merge($errors->get('type'), $errors->get('amount'), $errors->get('method'))" />
            </div>
        </form>
    @endif

    {{-- BILLS --}}
    @if ($booking->invoices->isNotEmpty())
        <div class="border-t border-slate-100 px-5 py-3 space-y-1.5">
            <div class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.bills') }}</div>
            @foreach ($booking->invoices as $invoice)
                <a href="{{ route('admin.hotel.invoices.show', $invoice) }}" target="_blank" class="flex items-center justify-between text-xs hover:text-brand-700 {{ $invoice->isVoided() ? 'line-through text-slate-400' : 'text-slate-700' }}">
                    <span><span class="font-semibold">{{ $invoice->invoice_no }}</span> · {{ $invoice->type->label() }} · {{ $invoice->issued_at->format('d M Y H:i') }}</span>
                    <span class="font-bold">{{ $currency }}{{ number_format((float) $invoice->total, 2) }}</span>
                </a>
            @endforeach
        </div>
    @endif
</div>
