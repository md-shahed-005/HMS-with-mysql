@php
    $user = Auth::user();
    $unreadCount = $user?->unreadNotifications()->count() ?? 0;
    // $appName, $clientContext and $switchableClients come from ClientBrandingComposer
    $currentRole = $user?->roles->first()?->name ?? 'User';
@endphp

<header class="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between border-b border-slate-200/80 bg-white/95 backdrop-blur-md px-4 sm:px-6 lg:px-8 transition-colors">
    <!-- Left side: Mobile Toggle & Breadcrumb / App Context -->
    <div class="flex items-center gap-3 sm:gap-4">
        <!-- Mobile menu toggle button -->
        <button type="button"
                @click="sidebarOpen = true"
                class="lg:hidden inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500 transition-colors"
                aria-label="Open sidebar">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
            </svg>
        </button>

        <!-- Context Pill / Breadcrumb -->
        <div class="flex items-center gap-2 text-sm">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-brand-50 text-brand-700 font-semibold text-xs border border-brand-100">
                <span class="w-1.5 h-1.5 rounded-full bg-brand-600 animate-pulse"></span>
                Admin
            </span>
            <span class="text-slate-300">/</span>
            <span class="font-medium text-slate-800 text-sm hidden sm:inline">
                @if(request()->routeIs('admin.dashboard'))
                    {{ __('admin.dashboard') }}
                @elseif(request()->routeIs('admin.users.*'))
                    {{ __('admin.users') }}
                @elseif(request()->routeIs('admin.roles.*'))
                    {{ __('admin.roles') }}
                @elseif(request()->routeIs('admin.clients.*'))
                    {{ __('admin.clients') }}
                @elseif(request()->routeIs('admin.activity.*'))
                    {{ __('admin.activity') }}
                @elseif(request()->routeIs('admin.backups.*'))
                    {{ __('admin.backups') }}
                @elseif(request()->routeIs('admin.settings.*'))
                    {{ __('admin.settings') }}
                @elseif(request()->routeIs('admin.notifications.*'))
                    {{ __('admin.notifications') }}
                @elseif(request()->routeIs('profile.*'))
                    {{ __('Profile') }}
                @else
                    {{ $appName }}
                @endif
            </span>
        </div>
    </div>

    <!-- Right side: Actions, Language Switcher, Notifications & Profile -->
    <div class="flex items-center gap-2 sm:gap-3">
        <!-- Client Switcher (super client only) / Current Client badge -->
        @if ($clientContext->isSuper())
            <form method="POST" action="{{ route('admin.clients.switch') }}" class="hidden sm:block">
                @csrf
                <label for="client-switcher" class="sr-only">{{ __('admin.viewing_client') }}</label>
                <select id="client-switcher"
                        name="client_id"
                        onchange="this.form.submit()"
                        title="{{ __('admin.viewing_client') }}"
                        class="max-w-[12rem] rounded-xl border-slate-200/80 bg-slate-100 py-1.5 pl-3 pr-8 text-xs font-semibold text-slate-700 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <option value="" @selected($clientContext->isViewingAll())>{{ __('admin.all_clients') }}</option>
                    @foreach ($switchableClients as $switchable)
                        <option value="{{ $switchable->id }}" @selected($clientContext->viewingClient()?->is($switchable))>
                            {{ $switchable->name }}{{ $switchable->is_super ? ' ★' : '' }}
                        </option>
                    @endforeach
                </select>
            </form>
        @elseif ($clientContext->actingClient())
            <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-brand-50 text-brand-700 border border-brand-100 text-xs font-semibold max-w-[12rem] truncate"
                  title="{{ __('admin.client') }}">
                {{ $clientContext->actingClient()->name }}
            </span>
        @endif

        <!-- Language Switcher Pill -->
        <div class="inline-flex items-center p-0.5 rounded-xl bg-slate-100 border border-slate-200/80 text-xs font-semibold">
            @foreach (config('app.supported_locales', ['en' => 'English', 'bn' => 'বাংলা']) as $code => $label)
                <a href="{{ route('locale.switch', $code) }}"
                   class="px-2.5 py-1 rounded-lg transition-all {{ app()->getLocale() === $code ? 'bg-white text-brand-700 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800' }}"
                   title="{{ $label }}">
                    {{ strtoupper($code) }}
                </a>
            @endforeach
        </div>

        <!-- Notifications Bell -->
        <a href="{{ route('admin.notifications.index') }}"
           class="relative inline-flex items-center justify-center p-2 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-brand-500 transition-colors"
           title="{{ __('admin.notifications') }}">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
            </svg>
            @if ($unreadCount > 0)
                <span class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500 ring-2 ring-white"></span>
                </span>
            @endif
        </a>

        <!-- Divider -->
        <div class="h-6 w-px bg-slate-200 hidden sm:block"></div>

        <!-- User Profile Dropdown -->
        <x-dropdown align="right" width="56">
            <x-slot name="trigger">
                <button class="flex items-center gap-2.5 p-1 sm:px-2.5 sm:py-1.5 rounded-xl hover:bg-slate-100 text-left transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500">
                    <div class="relative shrink-0">
                        <img class="h-8 w-8 rounded-full object-cover ring-2 ring-brand-500/20 shadow-2xs"
                             src="{{ $user->avatar_url }}"
                             alt="{{ $user->name }}">
                        <span class="absolute bottom-0 right-0 block h-2 w-2 rounded-full bg-emerald-500 ring-1.5 ring-white"></span>
                    </div>
                    <div class="hidden md:block leading-tight">
                        <div class="font-semibold text-xs text-slate-800 tracking-tight">{{ $user->name }}</div>
                        <div class="text-2xs text-slate-500 capitalize">{{ str_replace('-', ' ', $currentRole) }}</div>
                    </div>
                    <svg class="hidden sm:block w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>
            </x-slot>

            <x-slot name="content">
                <div class="px-4 py-2.5 border-b border-slate-100">
                    <p class="text-xs font-semibold text-slate-900 truncate">{{ $user->name }}</p>
                    <p class="text-2xs text-slate-500 truncate">{{ $user->email }}</p>
                    <div class="mt-1.5">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-2xs font-semibold bg-brand-50 text-brand-700">
                            {{ $currentRole }}
                        </span>
                    </div>
                </div>

                <div class="py-1">
                    <x-dropdown-link :href="route('profile.edit')">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                        {{ __('Profile') }}
                    </x-dropdown-link>

                    @can('settings.manage')
                    <x-dropdown-link :href="route('admin.settings.edit')">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        {{ __('admin.settings') }}
                    </x-dropdown-link>
                    @endcan
                </div>

                <div class="border-t border-slate-100 py-1">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                class="flex items-center gap-2 w-full px-3.5 py-2 text-start text-sm text-rose-600 hover:text-rose-700 hover:bg-rose-50/60 rounded-md transition duration-150">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                            {{ __('Log Out') }}
                        </button>
                    </form>
                </div>
            </x-slot>
        </x-dropdown>
    </div>
</header>
