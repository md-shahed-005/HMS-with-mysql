<x-app-layout>
    <div class="space-y-8">
        {{-- HERO WELCOME BANNER --}}
        <div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-slate-900 via-brand-950 to-slate-900 p-6 sm:p-8 text-white shadow-xl shadow-brand-950/20">
            <!-- Background Decorative Ambient Glows -->
            <div class="absolute -top-24 -right-24 h-64 w-64 rounded-full bg-brand-500/20 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 h-64 w-64 rounded-full bg-violet-500/20 blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col md:flex-row md:items-center md:justify-between gap-6">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 backdrop-blur-md text-xs font-medium text-brand-200 border border-white/10">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        {{ now()->format('l, F j, Y') }}
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Welcome back, <span class="bg-gradient-to-r from-white via-brand-100 to-brand-300 bg-clip-text text-transparent">{{ Auth::user()->name }}</span> 👋
                    </h1>
                    <p class="text-slate-300 text-sm max-w-2xl leading-relaxed">
                        Here is what is happening across your platform today. Monitor active accounts, security roles, and system activities at a glance.
                    </p>
                </div>

                {{-- Action Shortcuts --}}
                <div class="flex flex-wrap items-center gap-3">
                    @can('users.create')
                        <a href="{{ route('admin.users.create') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-semibold shadow-lg shadow-brand-600/30 transition-all hover:scale-[1.02] active:scale-[0.98]">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>{{ __('admin.new') }} {{ __('admin.users') }}</span>
                        </a>
                    @endcan

                    @can('backups.manage')
                        <a href="{{ route('admin.backups.index') }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-semibold backdrop-blur-md border border-white/15 transition-all">
                            <svg class="w-4 h-4 text-brand-300" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                            </svg>
                            <span>{{ __('admin.backups') }}</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- METRICS CARDS GRID --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            {{-- Card 1: Total Users --}}
            <div class="group relative overflow-hidden rounded-2xl bg-white p-6 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-brand-200 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('admin.total_users') }}</span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 group-hover:scale-110 group-hover:bg-brand-600 group-hover:text-white transition-all duration-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ number_format($totalUsers) }}</span>
                    <span class="text-xs font-semibold text-slate-500">accounts</span>
                </div>
                <div class="mt-4 flex items-center justify-between pt-4 border-t border-slate-100 text-xs text-slate-500">
                    <span>Registered in system</span>
                    @can('users.view')
                        <a href="{{ route('admin.users.index') }}" class="font-semibold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                            <span>Manage</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Card 2: Active Users --}}
            <div class="group relative overflow-hidden rounded-2xl bg-white p-6 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-emerald-200 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('admin.active_users') }}</span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 group-hover:scale-110 group-hover:bg-emerald-600 group-hover:text-white transition-all duration-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    @php
                        $activeRate = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100) : 0;
                    @endphp
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                        {{ $activeRate }}%
                    </span>
                </div>
                <div class="mt-4 flex items-center justify-between pt-4 border-t border-slate-100 text-xs text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Active & Enabled</span>
                    </div>
                    <span class="text-slate-400">{{ $totalUsers - $activeUsers }} inactive</span>
                </div>
            </div>

            {{-- Card 3: Roles & Permissions --}}
            <div class="group relative overflow-hidden rounded-2xl bg-white p-6 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-violet-200 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ __('admin.roles') }}</span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-600 group-hover:scale-110 group-hover:bg-violet-600 group-hover:text-white transition-all duration-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-baseline gap-2">
                    <span class="text-3xl font-extrabold tracking-tight text-slate-900">{{ number_format($rolesCount) }}</span>
                    <span class="text-xs font-semibold text-slate-500">defined tiers</span>
                </div>
                <div class="mt-4 flex items-center justify-between pt-4 border-t border-slate-100 text-xs text-slate-500">
                    <span>Role-Based Access</span>
                    @can('roles.manage')
                        <a href="{{ route('admin.roles.index') }}" class="font-semibold text-violet-600 hover:text-violet-700 flex items-center gap-1">
                            <span>Configure</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" /></svg>
                        </a>
                    @endcan
                </div>
            </div>

            {{-- Card 4: System Health --}}
            <div class="group relative overflow-hidden rounded-2xl bg-white p-6 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-sky-200 transition-all duration-200">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400">System State</span>
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-sky-50 text-sky-600 group-hover:scale-110 group-hover:bg-sky-600 group-hover:text-white transition-all duration-200">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 14.25h13.5m-13.5 0a3 3 0 01-3-3m3 3a3 3 0 100 6h13.5a3 3 0 100-6m-16.5-3a3 3 0 013-3h13.5a3 3 0 013 3m-19.5 0a4.5 4.5 0 01.9-2.7L5.75 5.1a2.25 2.25 0 011.8-1.1h8.9a2.25 2.25 0 011.8 1.1l2.1 3.45A4.5 4.5 0 0121 11.25" />
                        </svg>
                    </div>
                </div>
                <div class="mt-4 flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Healthy
                    </span>
                    <span class="text-xs text-slate-400">PHP {{ PHP_MAJOR_VERSION }}.{{ PHP_MINOR_VERSION }}</span>
                </div>
                <div class="mt-4 flex items-center justify-between pt-4 border-t border-slate-100 text-xs text-slate-500">
                    <span class="truncate">Zone: {{ config('app.timezone') }}</span>
                    @can('settings.manage')
                        <a href="{{ route('admin.settings.edit') }}" class="font-semibold text-sky-600 hover:text-sky-700">Settings</a>
                    @endcan
                </div>
            </div>
        </div>

        {{-- MAIN TWO-COLUMN DASHBOARD SECTION --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            {{-- RECENT ACTIVITY AUDIT STREAM (2 COLUMNS) --}}
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">{{ __('admin.recent_activity') }}</h2>
                        <p class="text-xs text-slate-500">Real-time system events, updates, and administrator actions</p>
                    </div>

                    @can('activity.view')
                        <a href="{{ route('admin.activity.index') }}"
                           class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline">
                            <span>View full log</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    @endcan
                </div>

                <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
                    @can('activity.view')
                        <ul class="divide-y divide-slate-100">
                            @forelse ($recentActivity as $a)
                                <li class="p-4 sm:px-6 hover:bg-slate-50/70 transition-colors flex items-start gap-4">
                                    {{-- User Avatar or System Icon --}}
                                    <div class="shrink-0 mt-0.5">
                                        @if($a->causer)
                                            <img src="{{ $a->causer->avatar_url }}" alt="{{ $a->causer->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-slate-100 shadow-2xs">
                                        @else
                                            <div class="h-9 w-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 shadow-2xs">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19.8 15.3M14.25 3.104c.251.023.501.05.75.082M19.8 15.3l-1.57.393A9.065 9.065 0 0112 15a9.065 9.065 0 00-6.23-.693L5 14.5m14.8.8l1.402 1.402c1.232 1.232.65 3.318-1.067 3.611A48.309 48.309 0 0112 21c-2.773 0-5.491-.235-8.135-.687-1.718-.293-2.3-2.379-1.067-3.61L5 14.5" />
                                                </svg>
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Activity Content --}}
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1">
                                            <span class="font-semibold text-xs text-slate-900">{{ $a->causer?->name ?? 'System Service' }}</span>
                                            
                                            {{-- Log Name Badge --}}
                                            @php
                                                $badgeClass = match($a->log_name) {
                                                    'auth' => 'bg-brand-50 text-brand-700 border-brand-200/60',
                                                    'backup' => 'bg-sky-50 text-sky-700 border-sky-200/60',
                                                    'settings' => 'bg-amber-50 text-amber-700 border-amber-200/60',
                                                    'user' => 'bg-emerald-50 text-emerald-700 border-emerald-200/60',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200/60',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase tracking-wider border {{ $badgeClass }}">
                                                {{ $a->log_name ?? 'log' }}
                                            </span>

                                            <span class="text-xs text-slate-400 ml-auto whitespace-nowrap">
                                                {{ $a->created_at->diffForHumans() }}
                                            </span>
                                        </div>

                                        <p class="text-sm text-slate-600 font-normal">
                                            {{ $a->description }}
                                            @if($a->subject_type)
                                                <span class="text-xs text-slate-400 font-mono bg-slate-50 px-1.5 py-0.5 rounded border border-slate-100">
                                                    {{ class_basename($a->subject_type) }} #{{ $a->subject_id }}
                                                </span>
                                            @endif
                                        </p>
                                    </div>
                                </li>
                            @empty
                                <div class="p-8 text-center">
                                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-medium text-slate-600">{{ __('admin.nothing_yet') }}</p>
                                    <p class="text-xs text-slate-400 mt-1">Actions performed across the admin panel will be logged here.</p>
                                </div>
                            @endforelse
                        </ul>
                    @else
                        <div class="p-8 text-center text-slate-500 text-sm">
                            You do not have permission to view activity logs.
                        </div>
                    @endcan
                </div>
            </div>

            {{-- RIGHT COLUMN: QUICK ACTIONS & SYSTEM INFORMATION --}}
            <div class="space-y-6">
                {{-- Quick Actions Tile Card --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">
                        {{ __('admin.quick_actions') }}
                    </h3>
                    <div class="grid grid-cols-2 gap-2.5">
                        @can('users.create')
                            <a href="{{ route('admin.users.create') }}"
                               class="flex flex-col items-center justify-center p-3 rounded-xl border border-slate-200/80 hover:border-brand-300 hover:bg-brand-50/50 hover:text-brand-700 text-slate-700 transition-all text-center group">
                                <div class="h-8 w-8 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                                </div>
                                <span class="text-xs font-semibold">New User</span>
                            </a>
                        @endcan

                        @can('roles.manage')
                            <a href="{{ route('admin.roles.create') }}"
                               class="flex flex-col items-center justify-center p-3 rounded-xl border border-slate-200/80 hover:border-violet-300 hover:bg-violet-50/50 hover:text-violet-700 text-slate-700 transition-all text-center group">
                                <div class="h-8 w-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" /></svg>
                                </div>
                                <span class="text-xs font-semibold">New Role</span>
                            </a>
                        @endcan

                        @can('backups.manage')
                            <a href="{{ route('admin.backups.index') }}"
                               class="flex flex-col items-center justify-center p-3 rounded-xl border border-slate-200/80 hover:border-sky-300 hover:bg-sky-50/50 hover:text-sky-700 text-slate-700 transition-all text-center group">
                                <div class="h-8 w-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" /></svg>
                                </div>
                                <span class="text-xs font-semibold">Run Backup</span>
                            </a>
                        @endcan

                        @can('settings.manage')
                            <a href="{{ route('admin.settings.edit') }}"
                               class="flex flex-col items-center justify-center p-3 rounded-xl border border-slate-200/80 hover:border-amber-300 hover:bg-amber-50/50 hover:text-amber-700 text-slate-700 transition-all text-center group">
                                <div class="h-8 w-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                </div>
                                <span class="text-xs font-semibold">Settings</span>
                            </a>
                        @endcan
                    </div>
                </div>

                {{-- System Overview Spec Widget --}}
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">
                        System Specifications
                    </h3>
                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Framework</span>
                            <span class="font-semibold text-slate-800">Laravel {{ app()->version() }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">PHP Version</span>
                            <span class="font-semibold text-slate-800">{{ PHP_VERSION }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Environment</span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-bold uppercase tracking-wider bg-slate-100 text-slate-700">
                                {{ app()->environment() }}
                            </span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Timezone</span>
                            <span class="font-mono text-slate-800">{{ config('app.timezone') }}</span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between">
                            <span class="text-slate-500">Default Locale</span>
                            <span class="font-semibold text-slate-800 uppercase">{{ app()->getLocale() }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>