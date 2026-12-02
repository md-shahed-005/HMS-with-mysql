<x-app-layout>
    <div class="space-y-6">
        {{-- PAGE HEADER & STATS --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.activity') }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ number_format($logs->total()) }} events
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Immutable security audit trail capturing user actions, administrative operations, and automated events.
                </p>
            </div>
        </div>

        {{-- FILTER TOOLBAR --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.activity.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Search activity description..."
                           class="w-full rounded-xl border-slate-300 bg-slate-50/50 pl-10 pr-4 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors">
                </div>

                <div class="w-full sm:w-56">
                    <select name="log"
                            class="w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 pl-3.5 pr-8 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors">
                        <option value="">All Log Channels</option>
                        @foreach ($logNames as $n)
                            <option value="{{ $n }}" @selected(request('log') === $n)>{{ ucfirst($n) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                        </svg>
                        <span>{{ __('admin.filter') }}</span>
                    </button>

                    @if(request()->hasAny(['q', 'log']))
                        <a href="{{ route('admin.activity.index') }}"
                           class="inline-flex items-center justify-center px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xs font-medium transition-colors">
                            {{ __('admin.clear_filters') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- ACTIVITY TABLE --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">Timestamp</th>
                            <th scope="col" class="px-3 py-3.5">Actor / Causer</th>
                            <th scope="col" class="px-3 py-3.5">Channel & Action</th>
                            <th scope="col" class="px-3 py-3.5">Subject Target</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6 text-right">Telemetry / Properties</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($logs as $log)
                            <tr class="hover:bg-slate-50/70 transition-colors align-top"
                                x-data="{ expanded: false }">
                                {{-- Timestamp --}}
                                <td class="py-4 pl-6 pr-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 text-xs">{{ $log->created_at->format('M d, Y') }}</div>
                                    <div class="text-2xs text-slate-400 mt-0.5">{{ $log->created_at->format('H:i:s') }} ({{ $log->created_at->diffForHumans() }})</div>
                                </td>

                                {{-- Causer --}}
                                <td class="px-3 py-4">
                                    <div class="flex items-center gap-2.5">
                                        @if($log->causer)
                                            <img src="{{ $log->causer->avatar_url }}"
                                                 alt="{{ $log->causer->name }}"
                                                 class="h-8 w-8 rounded-full object-cover ring-2 ring-slate-100 shrink-0">
                                            <div class="min-w-0">
                                                <span class="font-semibold text-xs text-slate-900 block truncate">{{ $log->causer->name }}</span>
                                                <span class="text-2xs text-slate-400 block truncate">{{ $log->causer->email }}</span>
                                            </div>
                                        @else
                                            <div class="h-8 w-8 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 shrink-0">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                                                </svg>
                                            </div>
                                            <span class="text-xs font-semibold text-slate-600 italic">System Automation</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Channel & Action --}}
                                <td class="px-3 py-4">
                                    @php
                                        $channelClass = match($log->log_name) {
                                            'auth' => 'bg-brand-50 text-brand-700 border-brand-200/80',
                                            'backup' => 'bg-sky-50 text-sky-700 border-sky-200/80',
                                            'settings' => 'bg-amber-50 text-amber-700 border-amber-200/80',
                                            'user' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                    @endphp
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase tracking-wider border {{ $channelClass }}">
                                            {{ $log->log_name }}
                                        </span>
                                        <span class="text-xs font-medium text-slate-800">{{ $log->description }}</span>
                                    </div>
                                </td>

                                {{-- Subject --}}
                                <td class="px-3 py-4 whitespace-nowrap">
                                    @if ($log->subject_type)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono border border-slate-200/70">
                                            {{ class_basename($log->subject_type) }} <span class="text-brand-600 font-bold">#{{ $log->subject_id }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-300 text-xs">—</span>
                                    @endif
                                </td>

                                {{-- Properties / JSON --}}
                                <td class="py-4 pl-3 pr-6 text-right">
                                    @if($log->properties && $log->properties->isNotEmpty())
                                        <button type="button"
                                                @click="expanded = !expanded"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 text-2xs font-semibold shadow-2xs transition-colors">
                                            <span x-text="expanded ? 'Hide JSON' : 'Inspect JSON'">Inspect JSON</span>
                                            <svg class="w-3.5 h-3.5 transform transition-transform" :class="{'rotate-180': expanded}" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </button>

                                        <div x-show="expanded"
                                             x-cloak
                                             class="mt-2 text-left bg-slate-900 text-slate-100 rounded-xl p-3 text-3xs font-mono overflow-x-auto max-w-sm ml-auto border border-slate-800 shadow-lg">
                                            <pre><code>{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</code></pre>
                                        </div>
                                    @else
                                        <span class="text-slate-300 text-2xs italic">None</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center">
                                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</p>
                                    <p class="text-xs text-slate-400 mt-1">No activity log entries match the selected filters.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($logs->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>