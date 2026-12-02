<x-app-layout>
    <div class="space-y-6">
        {{-- PAGE HEADER & TRIGGER ACTION --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.backups') }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ $files->count() }} archives
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Manage database snapshots, perform manual backups, and download archives for disaster recovery.
                </p>
            </div>

            <form method="POST"
                  action="{{ route('admin.backups.run') }}"
                  x-data="{ running: false }"
                  @submit="running = true">
                @csrf
                <button type="submit"
                        :disabled="running"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-gradient-to-r from-sky-600 to-brand-600 hover:from-sky-500 hover:to-brand-500 text-white text-xs font-bold shadow-sm shadow-sky-600/30 transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed">
                    <template x-if="!running">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9.75v6.75m0 0l-3-3m3 3l3-3m-8.25 6h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z" />
                        </svg>
                    </template>
                    <template x-if="running">
                        <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-text="running ? 'Generating Backup...' : '{{ __('admin.backup_now') }}'">{{ __('admin.backup_now') }}</span>
                </button>
            </form>
        </div>

        {{-- SUMMARY STATS TILES --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Backups</span>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $files->count() }}</div>
                <div class="mt-1 text-xs text-slate-500">Available on local disk</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Storage Consumption</span>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ round($files->sum('size'), 2) }} <span class="text-sm font-semibold text-slate-500">MB</span></div>
                <div class="mt-1 text-xs text-slate-500">Combined archive size</div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Latest Snapshot</span>
                <div class="mt-2 text-base font-bold text-slate-900 truncate">
                    {{ $files->first()['date'] ?? 'Never' }}
                </div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ $files->first() ? 'Ready for restoration' : 'No backups created yet' }}
                </div>
            </div>
        </div>

        {{-- BACKUPS LIST CARD --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Available Backup Archives</h2>
                <span class="text-xs text-slate-400">Directory: {{ config('backup.backup.name', 'Laravel') }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">Archive File Name</th>
                            <th scope="col" class="px-3 py-3.5">Archive Size</th>
                            <th scope="col" class="px-3 py-3.5">Created Date & Time</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($files as $f)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5m8.25 3v6.75m0 0l-3-3m3 3l3-3M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" />
                                            </svg>
                                        </div>
                                        <div>
                                            <span class="font-bold text-xs sm:text-sm text-slate-800 font-mono">{{ $f['name'] }}</span>
                                            <span class="text-3xs text-slate-400 block">ZIP compressed</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                        {{ $f['size'] }} MB
                                    </span>
                                </td>

                                <td class="px-3 py-4 whitespace-nowrap text-xs text-slate-600">
                                    {{ $f['date'] }}
                                </td>

                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.backups.download', $f['name']) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:text-brand-600 hover:border-brand-300 hover:bg-brand-50/50 text-xs font-semibold shadow-2xs transition-all">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        <span>{{ __('admin.download') }}</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-12 text-center">
                                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-700">No backup archives found</p>
                                    <p class="text-xs text-slate-400 mt-1">Generate your first database backup by clicking the button above.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>