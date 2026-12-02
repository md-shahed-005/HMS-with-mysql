@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $money = fn (string $amount) => $currency.number_format((float) $amount, 2);
    $mayLeaveDue = auth()->user()->can('bookings.checkout_with_due');
@endphp

<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.bookings.show', $booking),
            'title' => __('hotel::hotel.check_out_action').' · '.$booking->booking_no,
            'intro' => $booking->primaryBoarder?->name.' · '.__('hotel::hotel.leaving_on', ['date' => $checkOutDate->format('d M Y')]),
        ])

        {{-- STEP 1: ITEMS STILL OUT --}}
        <div class="rounded-2xl bg-white border p-6 shadow-xs space-y-4 {{ $unreturned->isNotEmpty() ? 'border-amber-300' : 'border-slate-200/80' }}">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">1. {{ __('hotel::hotel.items_out') }}</h2>

            @forelse ($unreturned as $charge)
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 rounded-xl border border-slate-200 p-3">
                    <div class="text-sm">
                        <span class="font-bold text-slate-900">{{ $charge->description }}</span>
                        <span class="text-xs text-slate-500">· {{ __('hotel::hotel.still_out', ['qty' => $charge->outstandingQuantity() + 0]) }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('admin.hotel.bookings.charges.return', [$booking, $charge]) }}">
                            @csrf
                            <input type="hidden" name="quantity" value="{{ $charge->outstandingQuantity() }}">
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-2xs font-bold">{{ __('hotel::hotel.all_returned') }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.hotel.bookings.charges.lost', [$booking, $charge]) }}" class="flex items-center gap-1.5">
                            @csrf
                            <input type="hidden" name="quantity" value="{{ $charge->outstandingQuantity() }}">
                            <input type="number" name="damage_amount" min="0" step="0.01" placeholder="{{ __('hotel::hotel.damage_amount') }}" class="w-32 rounded-lg border-slate-300 py-1.5 text-xs">
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 text-2xs font-bold hover:bg-rose-50">{{ __('hotel::hotel.lost_charge') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-sm text-emerald-700">{{ __('hotel::hotel.nothing_out') }}</p>
            @endforelse
            <x-input-error :messages="$errors->get('quantity')" />
        </div>

        {{-- STEP 2: FINAL BILL --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <h2 class="px-6 pt-5 text-sm font-bold text-slate-900 uppercase tracking-wider">2. {{ __('hotel::hotel.final_bill') }}</h2>
            <table class="mt-3 min-w-full text-sm divide-y divide-slate-100">
                <tbody class="divide-y divide-slate-100">
                    @foreach ($folio->lines as $line)
                        <tr>
                            <td class="py-2 pl-6 pr-3 text-slate-700">{{ $line['description'] }}</td>
                            <td class="px-3 py-2 text-right text-xs text-slate-500">{{ $line['quantity'] + 0 }} × {{ number_format((float) $line['unit_price'], 2) }}@if ((float) $line['discount'] > 0) − {{ number_format((float) $line['discount'], 2) }}@endif</td>
                            <td class="py-2 pl-3 pr-6 text-right font-semibold text-slate-900">{{ number_format((float) $line['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <dl class="border-t border-slate-200 px-6 py-4 space-y-1.5 text-sm">
                @if ((float) $folio->discount > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.bill_discount') }}</dt><dd>−{{ $money($folio->discount) }}</dd></div>
                @endif
                @if ((float) $folio->serviceCharge > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.service_charge_with_rate', ['rate' => $folio->serviceChargePercent + 0]) }}</dt><dd>{{ $money($folio->serviceCharge) }}</dd></div>
                @endif
                @if ((float) $folio->vat > 0)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.vat_with_rate', ['rate' => $folio->vatPercent + 0]) }}</dt><dd>{{ $money($folio->vat) }}</dd></div>
                @endif
                <div class="flex justify-between text-base"><dt class="font-bold">{{ __('hotel::hotel.total') }}</dt><dd class="font-extrabold">{{ $money($folio->total) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.paid') }}</dt><dd class="text-emerald-700">{{ $money($folio->paid) }}</dd></div>
                <div class="flex justify-between"><dt class="font-bold">{{ $folio->isOverpaid() ? __('hotel::hotel.to_give_back') : __('hotel::hotel.balance_due') }}</dt><dd class="font-extrabold">{{ $currency }}{{ number_format(abs((float) $folio->balance), 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.deposit_held') }}</dt><dd class="text-sky-700">{{ $money($folio->depositHeld) }}</dd></div>
            </dl>
        </div>

        {{-- STEP 3 + 4: DEPOSIT AND CASH --}}
        <form method="POST" action="{{ route('admin.hotel.bookings.check-out.store', $booking) }}" class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5"
              x-data="{
                  held: {{ (float) $folio->depositHeld }},
                  balance: {{ (float) $folio->balance }},
                  adjust: {{ (float) $suggestedAdjustment }},
                  refundDeposit: {{ (float) $suggestedRefund }},
                  get due() { return Math.round((this.balance - this.adjust) * 100) / 100 },
              }">
            @csrf
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">3. {{ __('hotel::hotel.settle') }}</h2>

            @if ((float) $folio->depositHeld > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="deposit_adjustment" :value="__('hotel::hotel.deposit_to_bill')" />
                        <input id="deposit_adjustment" type="number" name="deposit_adjustment" min="0" step="0.01" x-model.number="adjust" @input="refundDeposit = Math.max(0, Math.round((held - adjust) * 100) / 100)" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <x-input-label for="deposit_refund" :value="__('hotel::hotel.deposit_back')" />
                        <input id="deposit_refund" type="number" name="deposit_refund" min="0" step="0.01" x-model.number="refundDeposit" class="{{ $inputClass }}">
                    </div>
                </div>
                <p class="text-2xs text-slate-500">{{ __('hotel::hotel.whole_deposit_help', ['held' => $money($folio->depositHeld)]) }}</p>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div x-show="due > 0">
                    <x-input-label for="payment" :value="__('hotel::hotel.cash_received')" />
                    <input id="payment" type="number" name="payment" min="0" step="0.01" :value="due > 0 ? due : 0" class="{{ $inputClass }}">
                    @if ($mayLeaveDue)
                        <p class="text-2xs text-amber-600 mt-1">{{ __('hotel::hotel.may_leave_due') }}</p>
                    @endif
                </div>
                <div x-show="due < 0" x-cloak>
                    <x-input-label for="refund" :value="__('hotel::hotel.cash_given_back')" />
                    <input id="refund" type="number" name="refund" min="0" step="0.01" :value="due < 0 ? -due : 0" class="{{ $inputClass }}">
                </div>
            </div>

            <x-input-error :messages="array_merge($errors->get('booking'), $errors->get('deposit_refund'), $errors->get('deposit_adjustment'), $errors->get('payment'), $errors->get('refund'), $errors->get('amount'))" />

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.hotel.bookings.show', $booking) }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-semibold">{{ __('admin.cancel') }}</a>
                <button type="submit" @disabled($unreturned->isNotEmpty()) class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold disabled:opacity-40 disabled:cursor-not-allowed">
                    {{ __('hotel::hotel.complete_check_out') }}
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
