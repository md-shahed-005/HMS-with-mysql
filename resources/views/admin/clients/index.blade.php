<x-app-layout>
    <div class="space-y-6">
        {{-- PAGE HEADER & ACTIONS --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.clients') }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ number_format($clients->total()) }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Companies using the platform. Each client only sees its own users, roles and activity.
                </p>
            </div>

            <a href="{{ route('admin.clients.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30 transition-all hover:scale-[1.02] active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('admin.new') }} {{ __('admin.client') }}</span>
            </a>
        </div>

        {{-- FILTERS --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.clients.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <input type="search"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="{{ __('admin.search') }}"
                       class="flex-1 rounded-xl border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-800 focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                <select name="status"
                        class="rounded-xl border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-800 focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                    <option value="">{{ __('admin.any_status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.inactive') }}</option>
                </select>
                <button type="submit"
                        class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 transition-colors">
                    {{ __('admin.filter') }}
                </button>
            </form>
        </div>

        {{-- CLIENTS TABLE --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">{{ __('admin.client') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.email') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.primary_color') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.users_count') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th scope="col" class="relative py-3.5 pl-3 pr-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($clients as $client)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3">
                                    <div class="flex items-center gap-3">
                                        @if ($client->logo_url)
                                            <img src="{{ $client->logo_url }}" alt="{{ $client->name }}" class="h-10 w-10 rounded-xl object-contain bg-white ring-1 ring-slate-200 p-1 shrink-0">
                                        @else
                                            <div class="flex h-10 w-10 items-center justify-center rounded-xl text-white font-bold text-sm shrink-0"
                                                 style="background-color: {{ $client->primary_color }}">
                                                {{ mb_strtoupper(mb_substr($client->name, 0, 1)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm truncate flex items-center gap-1.5">
                                                <span>{{ $client->name }}</span>
                                                @if ($client->is_super)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-3xs font-semibold bg-purple-50 text-purple-700">{{ __('admin.super_client') }}</span>
                                                @endif
                                            </div>
                                            @if ($client->contact_person)
                                                <div class="text-2xs text-slate-400 mt-0.5">{{ $client->contact_person }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600">
                                    {{ $client->email ?? '—' }}
                                    @if ($client->phone)
                                        <div class="text-2xs text-slate-400">{{ $client->phone }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex items-center gap-2 text-xs font-mono text-slate-600">
                                        <span class="h-4 w-4 rounded-full ring-1 ring-slate-200" style="background-color: {{ $client->primary_color }}"></span>
                                        {{ strtoupper($client->primary_color) }}
                                    </span>
                                </td>
                                <td class="px-3 py-4 text-sm font-semibold text-slate-800">{{ number_format($client->users_count) }}</td>
                                <td class="px-3 py-4">
                                    @if ($client->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>{{ __('admin.active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>{{ __('admin.inactive') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap text-xs">
                                    <div class="inline-flex items-center gap-1.5">
                                        <form method="POST" action="{{ route('admin.clients.switch') }}">
                                            @csrf
                                            <input type="hidden" name="client_id" value="{{ $client->id }}">
                                            <button type="submit"
                                                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 font-semibold transition-colors"
                                                    title="Show only this client's data">
                                                View
                                            </button>
                                        </form>
                                        <a href="{{ route('admin.clients.edit', $client) }}"
                                           class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-brand-700 hover:bg-brand-50 font-semibold transition-colors">
                                            {{ __('admin.edit') }}
                                        </a>
                                        @unless ($client->is_super)
                                            <form method="POST"
                                                  action="{{ route('admin.clients.destroy', $client) }}"
                                                  onsubmit="return confirm(@js(__('admin.confirm')))">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white text-rose-600 hover:bg-rose-50 font-semibold transition-colors">
                                                    {{ __('admin.delete') }}
                                                </button>
                                            </form>
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center">
                                    <p class="text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($clients->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $clients->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
