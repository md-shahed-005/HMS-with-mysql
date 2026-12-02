@php
    $filterClass = 'w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.bookings'),
            'intro' => __('hotel::hotel.bookings_intro'),
            'count' => $bookings->total(),
            'createUrl' => route('admin.hotel.bookings.create'),
            'createPermission' => 'bookings.create',
        ])

        <a href="{{ route('admin.hotel.bookings.export') }}" class="inline-flex text-xs font-semibold text-emerald-700 hover:underline">{{ __('admin.export_excel') }}</a>

        {{-- TABS --}}
        <div class="flex flex-wrap gap-2">
            @foreach (\Modules\Hotel\Http\Controllers\BookingController::VIEWS as $tab)
                <a href="{{ route('admin.hotel.bookings.index', ['view' => $tab] + request()->only('q')) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition-colors {{ $view === $tab ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ __('hotel::hotel.booking_view.'.$tab) }}
                </a>
            @endforeach
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.hotel.bookings.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                <input type="hidden" name="view" value="{{ $view }}">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('hotel::hotel.booking_search_placeholder') }}" class="{{ $filterClass }} flex-1 px-4">

                <select name="status" class="{{ $filterClass }} lg:w-44 pl-3.5 pr-8">
                    <option value="">{{ __('admin.any_status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs">{{ __('admin.filter') }}</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">{{ __('hotel::hotel.booking_no') }}</th>
                            @if ($showClientColumn)
                                <th scope="col" class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.boarder') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.rooms') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.check_in') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.check_out') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($bookings as $booking)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3">
                                    <a href="{{ route('admin.hotel.bookings.show', $booking) }}" class="font-bold text-brand-700 hover:underline">{{ $booking->booking_no }}</a>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $booking->client?->name ?? '—' }}</td>
                                @endif
                                <td class="px-3 py-4 text-xs sm:text-sm">
                                    <div class="font-semibold text-slate-900">{{ $booking->primaryBoarder?->name }}</div>
                                    <div class="text-2xs text-slate-400">{{ $booking->primaryBoarder?->phone }}</div>
                                </td>
                                <td class="px-3 py-4 text-xs text-slate-700">{{ $booking->activeBookingRooms->map(fn ($span) => $span->room?->room_number)->implode(', ') ?: '—' }}</td>
                                <td class="px-3 py-4 text-xs text-slate-700">{{ $booking->check_in_date->format('d M Y') }}</td>
                                <td class="px-3 py-4 text-xs text-slate-700">{{ $booking->check_out_date?->format('d M Y') ?? __('hotel::hotel.open_stay') }}</td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showClientColumn ? 7 : 6 }}" class="py-12 text-center text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bookings->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $bookings->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
