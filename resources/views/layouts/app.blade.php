@php
    // $appName, $appLogoUrl and $brandCssVariables come from ClientBrandingComposer
    $user = Auth::user();
    $currentRole = $user?->roles->first()?->name ?? 'User';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $appName }} - Admin</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet" />

        <!-- Scripts & Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Client brand palette (generated from the client's primary color) -->
        <style>:root { {{ $brandCssVariables }} }</style>
    </head>
    <body class="h-full font-sans antialiased text-slate-800 bg-slate-50 selection:bg-brand-500 selection:text-white"
          x-data="{ sidebarOpen: false }">

        <!-- Mobile Drawer Overlay -->
        <div x-show="sidebarOpen"
             x-cloak
             class="relative z-50 lg:hidden"
             role="dialog"
             aria-modal="true">
            <div x-show="sidebarOpen"
                 x-transition:enter="transition-opacity ease-linear duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-linear duration-300"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"
                 @click="sidebarOpen = false"></div>

            <div class="fixed inset-0 flex">
                <div x-show="sidebarOpen"
                     x-transition:enter="transition ease-in-out duration-300 transform"
                     x-transition:enter-start="-translate-x-full"
                     x-transition:enter-end="translate-x-0"
                     x-transition:leave="transition ease-in-out duration-300 transform"
                     x-transition:leave-start="translate-x-0"
                     x-transition:leave-end="-translate-x-full"
                     class="relative mr-16 flex w-full max-w-xs flex-1 flex-col bg-white shadow-2xl">

                    <!-- Mobile Close Button -->
                    <div class="absolute top-0 right-0 -mr-12 pt-4">
                        <button type="button"
                                @click="sidebarOpen = false"
                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900/80 text-white hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-white">
                            <span class="sr-only">Close sidebar</span>
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <!-- Mobile Sidebar Header -->
                    <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-6">
                        @if ($appLogoUrl)
                            <img src="{{ $appLogoUrl }}" alt="{{ $appName }}" class="h-8 w-auto max-w-[120px] object-contain">
                        @else
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-tr from-brand-600 to-brand-800 text-white shadow-md shadow-brand-500/25">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                                </svg>
                            </div>
                        @endif
                        <span class="font-bold text-base tracking-tight text-slate-900 truncate">{{ $appName }}</span>
                    </div>

                    <!-- Mobile Sidebar Menu -->
                    <div class="flex-1 overflow-y-auto px-4 py-6">
                        @include('admin.partials.menu')
                    </div>
                </div>
            </div>
        </div>

        <!-- Desktop Static Sidebar -->
        <aside class="hidden lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 xl:w-72 lg:flex-col border-r border-slate-200/80 bg-white shadow-xs">
            <!-- Brand / Logo Area -->
            <div class="flex h-16 shrink-0 items-center justify-between border-b border-slate-100 px-6">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    @if ($appLogoUrl)
                        <img src="{{ $appLogoUrl }}" alt="{{ $appName }}" class="h-8 w-auto max-w-[140px] object-contain">
                    @else
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-tr from-brand-600 to-brand-800 text-white shadow-md shadow-brand-500/20 group-hover:scale-105 transition-transform duration-200">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                            </svg>
                        </div>
                    @endif
                    <div class="leading-tight truncate">
                        <span class="font-bold text-base tracking-tight text-slate-900 block truncate group-hover:text-brand-600 transition-colors">{{ $appName }}</span>
                        <span class="text-2xs font-semibold text-slate-400 uppercase tracking-wider">Console</span>
                    </div>
                </a>
            </div>

            <!-- Scrollable Navigation Area -->
            <div class="flex-1 overflow-y-auto px-4 py-6">
                @include('admin.partials.menu')
            </div>

            <!-- Bottom User Card in Sidebar -->
            <div class="p-3 border-t border-slate-100 bg-slate-50/50">
                <div class="flex items-center justify-between gap-3 p-2 rounded-xl bg-white border border-slate-200/60 shadow-2xs">
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 min-w-0 flex-1 hover:opacity-80 transition-opacity">
                        <img class="h-8 w-8 rounded-full object-cover ring-2 ring-brand-500/20 shrink-0"
                             src="{{ $user?->avatar_url }}"
                             alt="{{ $user?->name }}">
                        <div class="truncate">
                            <div class="text-xs font-bold text-slate-800 truncate">{{ $user?->name }}</div>
                            <div class="text-2xs text-slate-400 capitalize truncate">{{ str_replace('-', ' ', $currentRole) }}</div>
                        </div>
                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                                title="{{ __('Log Out') }}"
                                class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Area -->
        <div class="lg:pl-64 xl:pl-72 flex flex-col min-h-screen">
            <!-- Top Sticky Navigation Bar -->
            @include('layouts.navigation')

            <!-- Global Toast / Alert Banners -->
            <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 pt-4">
                @if (session('status'))
                    <div x-data="{ show: true }"
                         x-show="show"
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-200"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="mb-4 flex items-center justify-between gap-3 p-4 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-900 shadow-xs">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500 text-white shadow-2xs">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                                </svg>
                            </div>
                            <span class="text-sm font-medium">{{ session('status') }}</span>
                        </div>
                        <button type="button"
                                @click="show = false"
                                class="p-1 rounded-lg text-emerald-700 hover:bg-emerald-100 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 flex items-start gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-900 shadow-xs" role="alert">
                        <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-500 text-white shadow-2xs">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                            </svg>
                        </div>
                        <div class="text-sm">
                            <p class="font-semibold">{{ __('admin.fix_errors') }}</p>
                            <ul class="mt-1 list-disc pl-5 space-y-0.5 text-rose-800">
                                @foreach ($errors->all() as $message)
                                    <li>{{ $message }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div x-data="{ show: true }"
                         x-show="show"
                         class="mb-4 flex items-center justify-between gap-3 p-4 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-900 shadow-xs">
                        <div class="flex items-center gap-3">
                            <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-500 text-white shadow-2xs">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                            </div>
                            <span class="text-sm font-medium">{{ session('error') }}</span>
                        </div>
                        <button type="button"
                                @click="show = false"
                                class="p-1 rounded-lg text-rose-700 hover:bg-rose-100 transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                @endif
            </div>

            <!-- Page Header (Optional Slot) -->
            @isset($header)
                <div class="border-b border-slate-200/60 bg-white/60">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </div>
            @endisset

            <!-- Page Main Content Slot -->
            <main class="flex-1 py-8 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full">
                {{ $slot }}
            </main>

            <!-- Footer -->
            <footer class="mt-auto border-t border-slate-200/70 bg-white py-4 px-4 sm:px-6 lg:px-8 text-xs text-slate-500">
                <div class="max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-semibold text-slate-700">{{ $appName }}</span>
                        <span>&copy; {{ date('Y') }}</span>
                        <span class="text-slate-300">•</span>
                        <span>Enterprise Core</span>
                    </div>
                    <div class="flex items-center gap-3 text-slate-400">
                        <span class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Operational
                        </span>
                        <span>PHP {{ PHP_MAJOR_VERSION }}.{{ PHP_MINOR_VERSION }}</span>
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>
