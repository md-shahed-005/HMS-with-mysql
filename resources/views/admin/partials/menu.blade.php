@php
    $moduleMenu = app(\App\Support\MenuRegistry::class)->grouped();
    $unreadCount = auth()->user()?->unreadNotifications()->count() ?? 0;
@endphp

<div class="space-y-6">
    {{-- CLIENT SWITCHER (small screens; the header has it on larger screens) --}}
    @if ($clientContext->isSuper())
        <form method="POST" action="{{ route('admin.clients.switch') }}" class="sm:hidden px-1">
            @csrf
            <label for="client-switcher-mobile" class="block px-2 mb-1 text-2xs font-bold uppercase tracking-wider text-slate-400">
                {{ __('admin.viewing_client') }}
            </label>
            <select id="client-switcher-mobile"
                    name="client_id"
                    onchange="this.form.submit()"
                    class="w-full rounded-xl border-slate-200 bg-slate-50 py-2 text-sm font-semibold text-slate-700 focus:border-brand-600 focus:ring-brand-500">
                <option value="" @selected($clientContext->isViewingAll())>{{ __('admin.all_clients') }}</option>
                @foreach ($switchableClients as $switchable)
                    <option value="{{ $switchable->id }}" @selected($clientContext->viewingClient()?->is($switchable))>{{ $switchable->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    {{-- OVERVIEW SECTION --}}
    <div>
        <div class="px-3 text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">
            {{ __('admin.overview') }}
        </div>
        <nav class="space-y-1">
            <a href="{{ route('admin.dashboard') }}"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                </svg>
                <span>{{ __('admin.dashboard') }}</span>
            </a>
        </nav>
    </div>

    {{-- ACCESS MANAGEMENT --}}
    @if(auth()->user()?->can('users.view') || auth()->user()?->can('roles.manage') || auth()->user()?->can('clients.manage'))
    <div>
        <div class="px-3 text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">
            {{ __('admin.access_control') }}
        </div>
        <nav class="space-y-1">
            @can('users.view')
            <a href="{{ route('admin.users.index') }}"
               class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.users.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.users.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                    </svg>
                    <span>{{ __('admin.users') }}</span>
                </div>
            </a>
            @endcan

            @can('roles.manage')
            <a href="{{ route('admin.roles.index') }}"
               class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.roles.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.roles.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                    <span>{{ __('admin.roles') }}</span>
                </div>
            </a>
            @endcan

            @can('clients.manage')
            <a href="{{ route('admin.clients.index') }}"
               class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.clients.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.clients.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                    <span>{{ __('admin.clients') }}</span>
                </div>
            </a>
            @endcan
        </nav>
    </div>
    @endif

    {{-- SYSTEM & OPERATIONS --}}
    @if(auth()->user()?->can('activity.view') || auth()->user()?->can('backups.manage') || auth()->user()?->can('settings.manage'))
    <div>
        <div class="px-3 text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">
            {{ __('admin.system') }}
        </div>
        <nav class="space-y-1">
            @can('activity.view')
            <a href="{{ route('admin.activity.index') }}"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.activity.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.activity.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ __('admin.activity') }}</span>
            </a>
            @endcan

            @can('backups.manage')
            <a href="{{ route('admin.backups.index') }}"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.backups.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.backups.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 5.625c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125" />
                </svg>
                <span>{{ __('admin.backups') }}</span>
            </a>
            @endcan

            @can('settings.manage')
            <a href="{{ route('admin.settings.edit') }}"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.settings.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.settings.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{{ __('admin.settings') }}</span>
            </a>
            @endcan
        </nav>
    </div>
    @endif

    {{-- DYNAMIC MODULES (one heading per registered group) --}}
    @foreach ($moduleMenu as $groupName => $groupItems)
        @php
            $visibleItems = array_filter($groupItems, fn (array $item): bool => empty($item['permission']) || (bool) auth()->user()?->can($item['permission']));
        @endphp
        @if (count($visibleItems) > 0)
        <div>
            <div class="px-3 text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">
                {{ __($groupName) }}
            </div>
            <nav class="space-y-1">
                @foreach ($visibleItems as $item)
                    @php($isActiveItem = request()->routeIs(...(array) ($item['active'] ?? $item['route'])))
                    <a href="{{ route($item['route']) }}"
                       class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ $isActiveItem ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                        <svg class="w-5 h-5 shrink-0 {{ $isActiveItem ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] ?? 'M3.75 12h16.5m-16.5 3.75h16.5M3.75 19.5h16.5M5.625 4.5h12.75a1.875 1.875 0 010 3.75H5.625a1.875 1.875 0 010-3.75z' }}" />
                        </svg>
                        <span>{{ __($item['label']) }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
        @endif
    @endforeach

    {{-- NOTIFICATIONS & COMMUNICATION --}}
    <div>
        <div class="px-3 text-2xs font-bold uppercase tracking-wider text-slate-400 mb-2">
            Communication
        </div>
        <nav class="space-y-1">
            <a href="{{ route('admin.notifications.index') }}"
               class="group flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-medium transition-all duration-150 {{ request()->routeIs('admin.notifications.*') ? 'bg-gradient-to-r from-brand-600 to-brand-700 text-white shadow-sm shadow-brand-500/25 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100/80' }}">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 shrink-0 {{ request()->routeIs('admin.notifications.*') ? 'text-white' : 'text-slate-400 group-hover:text-slate-600' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    <span>{{ __('admin.notifications') }}</span>
                </div>
                @if ($unreadCount > 0)
                    <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold leading-none {{ request()->routeIs('admin.notifications.*') ? 'bg-white text-brand-700' : 'bg-rose-500 text-white' }} rounded-full shadow-2xs">
                        {{ $unreadCount }}
                    </span>
                @endif
            </a>
        </nav>
    </div>
</div>
