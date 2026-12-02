@php
    $filterClass = 'rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10';
    $statusClasses = ['sent' => 'bg-emerald-50 text-emerald-700', 'failed' => 'bg-rose-50 text-rose-700', 'queued' => 'bg-slate-100 text-slate-600'];
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.sms_logs'),
            'intro' => __('hotel::hotel.sms_logs_intro'),
            'count' => $logs->total(),
        ])

        <form method="GET" action="{{ route('admin.hotel.sms-logs.index') }}" class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs flex flex-col lg:flex-row gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.phone') }}" class="{{ $filterClass }} flex-1 px-4">
            <select name="event" class="{{ $filterClass }} pl-3.5 pr-8">
                <option value="">{{ __('hotel::hotel.all_types') }}</option>
                @foreach ($events as $event)
                    <option value="{{ $event->value }}" @selected(request('event') === $event->value)>{{ $event->label() }}</option>
                @endforeach
            </select>
            <select name="status" class="{{ $filterClass }} pl-3.5 pr-8">
                <option value="">{{ __('admin.any_status') }}</option>
                @foreach (array_keys($statusClasses) as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ __('hotel::hotel.sms_status.'.$status) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
        </form>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">{{ __('hotel::hotel.when') }}</th>
                            @if ($showClientColumn)
                                <th class="px-3 py-3">{{ __('admin.client') }}</th>
                            @endif
                            <th class="px-3 py-3">{{ __('admin.phone') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.message') }}</th>
                            <th class="py-3 pl-3 pr-6">{{ __('admin.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="py-2.5 pl-6 pr-3 text-xs text-slate-500 whitespace-nowrap">
                                    {{ $log->created_at->format('d M Y H:i') }}
                                    <div class="text-2xs">{{ $log->event->label() }}</div>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-700">{{ $log->client?->name }}</td>
                                @endif
                                <td class="px-3 py-2.5 text-xs font-semibold text-slate-800">{{ $log->to }}</td>
                                <td class="px-3 py-2.5 text-xs text-slate-700 max-w-md">{{ $log->body }}</td>
                                <td class="py-2.5 pl-3 pr-6">
                                    <span class="px-2 py-0.5 rounded-full text-2xs font-semibold {{ $statusClasses[$log->status] ?? '' }}">{{ __('hotel::hotel.sms_status.'.$log->status) }}</span>
                                    @if ($log->error)
                                        <div class="text-3xs text-rose-600 mt-0.5">{{ $log->error }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showClientColumn ? 5 : 4 }}" class="py-10 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($logs->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
