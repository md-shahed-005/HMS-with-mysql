@php
    $filterClass = 'rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10';
    $query = request()->only(['from', 'to', 'group']);
@endphp

<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $table->title }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    @if ($dated) {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }} @else {{ __('hotel::hotel.as_of_now') }} @endif
                </p>
            </div>
            <div class="inline-flex rounded-xl border border-slate-200/80 bg-white p-0.5 shadow-2xs">
                <a href="{{ route('admin.hotel.reports.show', [$report] + $query + ['format' => 'xlsx']) }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-emerald-700 rounded-lg">{{ __('admin.export_excel') }}</a>
                <a href="{{ route('admin.hotel.reports.show', [$report] + $query + ['format' => 'pdf']) }}" class="px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-rose-700 rounded-lg">{{ __('admin.export_pdf') }}</a>
            </div>
        </div>

        {{-- REPORT TABS --}}
        <div class="flex flex-wrap gap-2">
            @foreach ($reports as $name)
                <a href="{{ route('admin.hotel.reports.show', [$name] + $query) }}"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold border {{ $report === $name ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                    {{ __('hotel::hotel.report.'.$name) }}
                </a>
            @endforeach
        </div>

        @if ($dated)
            <form method="GET" action="{{ route('admin.hotel.reports.show', $report) }}" class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex flex-wrap items-end gap-3">
                <label class="text-xs font-semibold text-slate-600 space-y-1">
                    <span class="block">{{ __('hotel::hotel.from_date') }}</span>
                    <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="{{ $filterClass }} px-3">
                </label>
                <label class="text-xs font-semibold text-slate-600 space-y-1">
                    <span class="block">{{ __('hotel::hotel.to_date') }}</span>
                    <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="{{ $filterClass }} px-3">
                </label>
                @if ($report === 'income')
                    <label class="text-xs font-semibold text-slate-600 space-y-1">
                        <span class="block">{{ __('hotel::hotel.group_by') }}</span>
                        <select name="group" class="{{ $filterClass }} pl-3 pr-8">
                            <option value="day" @selected($group === 'day')>{{ __('hotel::hotel.by_day') }}</option>
                            <option value="month" @selected($group === 'month')>{{ __('hotel::hotel.by_month') }}</option>
                        </select>
                    </label>
                @endif
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
                <x-input-error :messages="$errors->get('to')" />
            </form>
        @endif

        @include('hotel::reports.partials.table', ['table' => $table])
    </div>
</x-app-layout>
