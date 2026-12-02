<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- PAGE HEADER & ACTIONS --}}
        @php
            $unreadCount = auth()->user()->unreadNotifications()->count();
        @endphp
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.notifications') }}</h1>
                    @if ($unreadCount > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                            {{ $unreadCount }} {{ __('admin.unread') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                            All Caught Up
                        </span>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    System notifications, user activities, and alerts dispatched to your account.
                </p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('admin.notifications.readAll') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 hover:text-brand-600 hover:border-brand-300 hover:bg-brand-50/50 text-xs font-semibold shadow-2xs transition-all">
                        <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>{{ __('admin.mark_all_read') }}</span>
                    </button>
                </form>
            @endif
        </div>

        {{-- NOTIFICATIONS LIST CARD --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <ul class="divide-y divide-slate-100">
                @forelse ($notifications as $n)
                    @php
                        $isUnread = is_null($n->read_at);
                        $title = $n->data['title'] ?? 'Notification';
                        $message = $n->data['message'] ?? '';
                        $url = $n->data['url'] ?? null;
                    @endphp
                    <li class="p-4 sm:p-5 transition-colors relative {{ $isUnread ? 'bg-brand-50/30 hover:bg-brand-50/50' : 'bg-white hover:bg-slate-50/60' }}">
                        @if($isUnread)
                            <div class="absolute inset-y-0 left-0 w-1 bg-brand-600"></div>
                        @endif

                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3.5">
                                {{-- Icon Circle --}}
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isUnread ? 'bg-brand-100 text-brand-600' : 'bg-slate-100 text-slate-500' }}">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                                    </svg>
                                </div>

                                {{-- Body --}}
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.notifications.read', $n->id) }}"
                                           class="text-xs sm:text-sm font-bold {{ $isUnread ? 'text-slate-900 hover:text-brand-600' : 'text-slate-700 hover:text-brand-600' }} transition-colors">
                                            {{ $title }}
                                        </a>
                                        @if($isUnread)
                                            <span class="h-2 w-2 rounded-full bg-brand-600"></span>
                                        @endif
                                    </div>

                                    @if($message)
                                        <p class="text-xs text-slate-600 leading-relaxed font-normal">
                                            {{ $message }}
                                        </p>
                                    @endif

                                    <div class="text-3xs text-slate-400 font-medium">
                                        {{ $n->created_at->diffForHumans() }} ({{ $n->created_at->format('M d, Y H:i') }})
                                    </div>
                                </div>
                            </div>

                            {{-- Action Link --}}
                            <div class="shrink-0">
                                <a href="{{ route('admin.notifications.read', $n->id) }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:text-brand-600 hover:bg-white shadow-2xs transition-colors">
                                    <span>View</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </li>
                @empty
                    <li class="py-16 text-center">
                        <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">{{ __('admin.nothing_yet') }}</p>
                        <p class="text-xs text-slate-400 mt-1">You are completely up to date. New alerts will show up here.</p>
                    </li>
                @endforelse
            </ul>

            @if($notifications->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>