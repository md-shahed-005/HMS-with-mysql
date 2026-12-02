@php
    $filterClass = 'rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.bills'),
            'intro' => __('hotel::hotel.bills_intro'),
            'count' => $invoices->total(),
        ])

        <form method="GET" action="{{ route('admin.hotel.invoices.index') }}" class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex flex-col lg:flex-row gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('hotel::hotel.invoice_search_placeholder') }}" class="{{ $filterClass }} flex-1 px-4">
            <select name="type" class="{{ $filterClass }} pl-3.5 pr-8">
                <option value="">{{ __('hotel::hotel.all_types') }}</option>
                @foreach ($types as $invoiceType)
                    <option value="{{ $invoiceType->value }}" @selected(request('type') === $invoiceType->value)>{{ $invoiceType->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
        </form>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">{{ __('hotel::hotel.bill_no') }}</th>
                            @if ($showClientColumn)
                                <th class="px-3 py-3">{{ __('admin.client') }}</th>
                            @endif
                            <th class="px-3 py-3">{{ __('hotel::hotel.booking') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.type') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('hotel::hotel.total') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('hotel::hotel.balance_due') }}</th>
                            <th class="py-3 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($invoices as $invoice)
                            <tr class="{{ $invoice->isVoided() ? 'text-slate-400' : '' }}">
                                <td class="py-2.5 pl-6 pr-3">
                                    <div class="font-semibold {{ $invoice->isVoided() ? 'line-through' : 'text-slate-900' }}">{{ $invoice->invoice_no }}</div>
                                    <div class="text-2xs text-slate-400">{{ $invoice->issued_at->format('d M Y H:i') }} @if ($invoice->isVoided()) · {{ __('hotel::hotel.voided') }} @endif</div>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-700">{{ $invoice->client?->name }}</td>
                                @endif
                                <td class="px-3 py-2.5 text-xs">
                                    <a href="{{ route('admin.hotel.bookings.show', $invoice->booking_id) }}" class="font-semibold text-brand-700 hover:underline">{{ $invoice->booking?->booking_no }}</a>
                                    <div class="text-2xs text-slate-400">{{ $invoice->booking?->primaryBoarder?->name }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-xs">{{ $invoice->type->label() }}</td>
                                <td class="px-3 py-2.5 text-right font-bold">{{ $currency }}{{ number_format((float) $invoice->total, 2) }}</td>
                                <td class="px-3 py-2.5 text-right text-xs">{{ $currency }}{{ number_format((float) $invoice->balance, 2) }}</td>
                                <td class="py-2.5 pl-3 pr-6 text-right whitespace-nowrap text-2xs font-semibold">
                                    <a href="{{ route('admin.hotel.invoices.show', $invoice) }}" target="_blank" class="text-brand-700 hover:underline">{{ __('hotel::hotel.print') }}</a>
                                    <a href="{{ route('admin.hotel.invoices.pdf', $invoice) }}" class="ml-2 text-slate-500 hover:underline">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showClientColumn ? 7 : 6 }}" class="py-10 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($invoices->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $invoices->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
