@php
    $tile = 'rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs';
    $label = 'text-2xs font-bold uppercase tracking-wider text-slate-400';
@endphp

<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.dashboard') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ $today->format('l, d M Y') }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @can('bookings.create')
                    <a href="{{ route('admin.hotel.bookings.create') }}" class="px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 text-white text-xs font-bold shadow-sm">{{ __('admin.new') }} {{ __('hotel::hotel.booking') }}</a>
                @endcan
                @can('rooms.view')
                    <a href="{{ route('admin.hotel.board') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700">{{ __('hotel::hotel.room_board') }}</a>
                @endcan
            </div>
        </div>

        {{-- TONIGHT --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="{{ $tile }}">
                <div class="{{ $label }}">{{ __('hotel::hotel.occupied_tonight') }}</div>
                <div class="mt-1 text-3xl font-extrabold text-rose-600">{{ $occupied }}<span class="text-base font-semibold text-slate-400"> / {{ $roomCount }}</span></div>
            </div>
            <div class="{{ $tile }}">
                <div class="{{ $label }}">{{ __('hotel::hotel.free_tonight') }}</div>
                <div class="mt-1 text-3xl font-extrabold text-emerald-600">{{ $free }}</div>
                <div class="text-2xs text-slate-400">{{ __('hotel::hotel.reserved_and_out', ['reserved' => $reserved, 'out' => $outOfUse]) }}</div>
            </div>
            <div class="{{ $tile }}">
                <div class="{{ $label }}">{{ __('hotel::hotel.in_house') }}</div>
                <div class="mt-1 text-3xl font-extrabold text-slate-900">{{ $inHouseCount }}</div>
                <div class="text-2xs text-slate-400">{{ trans_choice('hotel::hotel.open_stays_count', $openStayCount, ['count' => $openStayCount]) }}</div>
            </div>
            @if ($cashToday !== null)
                <div class="{{ $tile }}">
                    <div class="{{ $label }}">{{ __('hotel::hotel.cash_today') }}</div>
                    <div class="mt-1 text-3xl font-extrabold text-slate-900">{{ $currency }}{{ number_format((float) $cashToday, 0) }}</div>
                    @can('payments.view')
                        <a href="{{ route('admin.hotel.payments.index', ['from' => $today->format('Y-m-d'), 'to' => $today->format('Y-m-d')]) }}" class="text-2xs font-semibold text-brand-700 hover:underline">{{ __('hotel::hotel.payments') }} →</a>
                    @endcan
                </div>
            @endif
        </div>

        @if ($duesTotal !== null)
            <a href="{{ route('admin.hotel.reports.show', 'dues') }}" class="block rounded-2xl border p-4 {{ (float) $duesTotal > 0 ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50' }}">
                <span class="text-sm font-bold {{ (float) $duesTotal > 0 ? 'text-rose-800' : 'text-emerald-800' }}">
                    {{ __('hotel::hotel.dues_summary', ['amount' => $currency.number_format((float) $duesTotal, 2), 'count' => $duesCount]) }}
                </span>
            </a>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach (['arrivals' => $arrivals, 'departures' => $departures] as $listName => $list)
                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-100 flex items-center justify-between">
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.dashboard_'.$listName) }}</h2>
                        <span class="text-xs font-bold text-slate-500">{{ $list->count() }}</span>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @forelse ($list as $booking)
                            <li>
                                <a href="{{ route('admin.hotel.bookings.show', $booking) }}" class="flex items-center justify-between px-5 py-2.5 text-sm hover:bg-slate-50">
                                    <span>
                                        <span class="font-semibold text-slate-900">{{ $booking->primaryBoarder?->name }}</span>
                                        <span class="text-xs text-slate-500">{{ $booking->booking_no }}</span>
                                    </span>
                                    <span class="text-xs font-semibold text-slate-700">
                                        {{ __('hotel::hotel.room') }} {{ $booking->activeBookingRooms->map(fn ($span) => $span->room?->room_number)->implode(', ') }}
                                        @if ($listName === 'departures' && $booking->check_out_date?->lessThan($today))
                                            <span class="ml-1 text-rose-600">{{ __('hotel::hotel.overdue') }}</span>
                                        @endif
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="px-5 py-6 text-center text-xs text-slate-400">{{ __('hotel::hotel.nothing_today') }}</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>

        @if ($lowStock->isNotEmpty())
            <div class="rounded-2xl bg-white border border-amber-200 shadow-xs p-5">
                <h2 class="text-sm font-bold text-amber-800 uppercase tracking-wider mb-3">{{ __('hotel::hotel.low_stock') }}</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($lowStock as $item)
                        <a href="{{ route('admin.hotel.stock.index', ['item' => $item->id]) }}" class="rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">
                            {{ $item->name }}: {{ $item->stock_qty + 0 }} {{ $item->unit }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
