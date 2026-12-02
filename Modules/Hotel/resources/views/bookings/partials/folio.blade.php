{{-- The running bill box. Expects: $folio, $booking, $currency, $isOpen. --}}
@php
    $row = fn (string $label, string $amount, string $class = 'text-slate-900') => '<div class="flex justify-between"><dt class="text-slate-500">'.e($label).'</dt><dd class="font-semibold '.$class.'">'.e($currency).number_format((float) $amount, 2).'</dd></div>';
@endphp

<div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.running_bill') }}</h3>

    <dl class="space-y-2 text-sm">
        {!! $row(__('hotel::hotel.room_rent'), $folio->roomTotal) !!}
        {!! $row(__('hotel::hotel.charges'), $folio->chargesTotal) !!}
        @if ((float) $folio->discount > 0)
            {!! $row(__('hotel::hotel.bill_discount'), '-'.$folio->discount, 'text-emerald-700') !!}
        @endif
        @if ((float) $folio->serviceChargePercent > 0)
            {!! $row(__('hotel::hotel.service_charge_with_rate', ['rate' => $folio->serviceChargePercent + 0]), $folio->serviceCharge) !!}
        @endif
        @if ((float) $folio->vatPercent > 0)
            {!! $row(__('hotel::hotel.vat_with_rate', ['rate' => $folio->vatPercent + 0]), $folio->vat) !!}
        @endif
        <div class="flex justify-between border-t border-slate-100 pt-2">
            <dt class="font-bold text-slate-700">{{ __('hotel::hotel.total') }}</dt>
            <dd class="text-lg font-extrabold text-slate-900">{{ $currency }}{{ number_format((float) $folio->total, 2) }}</dd>
        </div>
        {!! $row(__('hotel::hotel.paid'), $folio->paid, 'text-emerald-700') !!}
        <div class="flex justify-between rounded-lg px-2 py-1.5 {{ $folio->owesMoney() ? 'bg-rose-50' : ($folio->isOverpaid() ? 'bg-amber-50' : 'bg-emerald-50') }}">
            <dt class="font-bold {{ $folio->owesMoney() ? 'text-rose-700' : ($folio->isOverpaid() ? 'text-amber-700' : 'text-emerald-700') }}">
                {{ $folio->isOverpaid() ? __('hotel::hotel.to_give_back') : __('hotel::hotel.balance_due') }}
            </dt>
            <dd class="text-lg font-extrabold {{ $folio->owesMoney() ? 'text-rose-700' : ($folio->isOverpaid() ? 'text-amber-700' : 'text-emerald-700') }}">
                {{ $currency }}{{ number_format(abs((float) $folio->balance), 2) }}
            </dd>
        </div>
        @if ((float) $folio->depositHeld > 0)
            {!! $row(__('hotel::hotel.deposit_held'), $folio->depositHeld, 'text-sky-700') !!}
        @endif
    </dl>

    @if ($booking->isOpenStay() && $isOpen)
        <p class="text-2xs text-slate-500">{{ __('hotel::hotel.rent_so_far') }}</p>
    @endif

    @if ($isOpen)
        @can('charges.discount')
            <details class="text-xs">
                <summary class="cursor-pointer font-semibold text-slate-500 hover:text-slate-800">{{ __('hotel::hotel.bill_discount') }}</summary>
                <form method="POST" action="{{ route('admin.hotel.bookings.discount', $booking) }}" class="mt-2 flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="number" name="discount" min="0" step="0.01" required value="{{ $booking->discount + 0 }}" class="w-28 rounded-lg border-slate-300 py-1.5 text-xs">
                    <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-white text-2xs font-semibold">{{ __('admin.save') }}</button>
                </form>
                <x-input-error :messages="$errors->get('discount')" />
            </details>
        @endcan
    @endif
</div>
