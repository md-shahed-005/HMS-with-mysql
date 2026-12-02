@php
    $filterClass = 'rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.payments'),
            'intro' => __('hotel::hotel.payments_intro'),
            'count' => $payments->total(),
        ])

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
                <div class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.money_in') }}</div>
                <div class="mt-1 text-xl font-extrabold text-emerald-700">{{ $currency }}{{ number_format((float) $moneyIn, 2) }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
                <div class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.money_out') }}</div>
                <div class="mt-1 text-xl font-extrabold text-rose-600">{{ $currency }}{{ number_format((float) $moneyOut, 2) }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
                <div class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.net_cash') }}</div>
                <div class="mt-1 text-xl font-extrabold text-slate-900">{{ $currency }}{{ number_format((float) $moneyIn - (float) $moneyOut, 2) }}</div>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.hotel.payments.index') }}" class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex flex-col lg:flex-row gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('hotel::hotel.payment_search_placeholder') }}" class="{{ $filterClass }} flex-1 px-4">
            <input type="date" name="from" value="{{ request('from') }}" class="{{ $filterClass }} px-3" title="{{ __('hotel::hotel.from_date') }}">
            <input type="date" name="to" value="{{ request('to') }}" class="{{ $filterClass }} px-3" title="{{ __('hotel::hotel.to_date') }}">
            <select name="type" class="{{ $filterClass }} pl-3.5 pr-8">
                <option value="">{{ __('hotel::hotel.all_types') }}</option>
                @foreach ($types as $paymentType)
                    <option value="{{ $paymentType->value }}" @selected(request('type') === $paymentType->value)>{{ $paymentType->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
        </form>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">{{ __('hotel::hotel.receipt') }}</th>
                            @if ($showClientColumn)
                                <th class="px-3 py-3">{{ __('admin.client') }}</th>
                            @endif
                            <th class="px-3 py-3">{{ __('hotel::hotel.booking') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.type') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('hotel::hotel.amount') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.by') }}</th>
                            <th class="py-3 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="py-2.5 pl-6 pr-3">
                                    <div class="font-semibold text-slate-900">{{ $payment->receipt_no }}</div>
                                    <div class="text-2xs text-slate-400">{{ $payment->paid_at->format('d M Y H:i') }}</div>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-700">{{ $payment->client?->name }}</td>
                                @endif
                                <td class="px-3 py-2.5 text-xs">
                                    <a href="{{ route('admin.hotel.bookings.show', $payment->booking_id) }}" class="font-semibold text-brand-700 hover:underline">{{ $payment->booking?->booking_no }}</a>
                                    <div class="text-2xs text-slate-400">{{ $payment->boarder?->name }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-xs text-slate-700">{{ $payment->type->label() }} · {{ $payment->method->label() }}</td>
                                <td class="px-3 py-2.5 text-right font-bold {{ $payment->type->isOutgoing() ? 'text-rose-600' : 'text-emerald-700' }}">{{ $payment->type->isOutgoing() ? '−' : '' }}{{ $currency }}{{ number_format((float) $payment->amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-xs text-slate-500">{{ $payment->receiver?->name }}</td>
                                <td class="py-2.5 pl-3 pr-6 text-right whitespace-nowrap text-2xs font-semibold">
                                    <a href="{{ route('admin.hotel.payments.receipt', $payment) }}" target="_blank" class="text-brand-700 hover:underline">{{ __('hotel::hotel.print') }}</a>
                                    <a href="{{ route('admin.hotel.payments.receipt-pdf', $payment) }}" class="ml-2 text-slate-500 hover:underline">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showClientColumn ? 7 : 6 }}" class="py-10 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $payments->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
