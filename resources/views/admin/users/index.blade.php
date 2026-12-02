<x-app-layout>
    <div class="space-y-6">
        {{-- PAGE HEADER & ACTIONS --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.users') }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ number_format($users->total()) }} {{ strtolower(__('admin.users')) }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Manage team accounts, assign security roles, and monitor user statuses across the platform.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @can('users.export')
                    <div class="inline-flex rounded-xl shadow-2xs border border-slate-200/80 bg-white p-0.5">
                        <a href="{{ route('admin.users.export', ['format' => 'xlsx'] + request()->query()) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-emerald-700 hover:bg-emerald-50/70 rounded-lg transition-colors"
                           title="Export as Microsoft Excel spreadsheet">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h17.25" />
                            </svg>
                            <span>{{ __('admin.export_excel') }}</span>
                        </a>
                        <span class="w-px h-5 self-center bg-slate-200"></span>
                        <a href="{{ route('admin.users.export', ['format' => 'pdf'] + request()->query()) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-rose-700 hover:bg-rose-50/70 rounded-lg transition-colors"
                           title="Export as PDF document">
                            <svg class="w-4 h-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                            </svg>
                            <span>{{ __('admin.export_pdf') }}</span>
                        </a>
                    </div>
                @endcan

                @can('users.create')
                    <a href="{{ route('admin.users.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30 transition-all hover:scale-[1.02] active:scale-[0.98]">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        <span>{{ __('admin.new') }} {{ __('admin.users') }}</span>
                    </a>
                @endcan
            </div>
        </div>

        {{-- FILTER & SEARCH TOOLBAR --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                {{-- Search Input with icon --}}
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5">
                        <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                        </svg>
                    </div>
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="{{ __('admin.search') }}"
                           class="w-full rounded-xl border-slate-300 bg-slate-50/50 pl-10 pr-4 py-2 text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors">
                </div>

                {{-- Role Filter --}}
                <div class="w-full lg:w-48">
                    <select name="role"
                            class="w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 pl-3.5 pr-8 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors">
                        <option value="">{{ __('admin.all_roles') }}</option>
                        @foreach ($roles as $r)
                            <option value="{{ $r }}" @selected(request('role') === $r)>{{ $r }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Status Filter --}}
                <div class="w-full lg:w-44">
                    <select name="status"
                            class="w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 pl-3.5 pr-8 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors">
                        <option value="">{{ __('admin.any_status') }}</option>
                        <option value="active" @selected(request('status') === 'active')>{{ __('admin.active') }}</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.inactive') }}</option>
                    </select>
                </div>

                {{-- Submit & Reset Buttons --}}
                <div class="flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 lg:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z" />
                        </svg>
                        <span>{{ __('admin.filter') }}</span>
                    </button>

                    @if(request()->hasAny(['q', 'role', 'status', 'sort', 'dir']))
                        <a href="{{ route('admin.users.index') }}"
                           class="inline-flex items-center justify-center px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xs font-medium transition-colors"
                           title="{{ __('admin.clear_filters') }}">
                            {{ __('admin.clear_filters') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- USERS DATA TABLE CARD --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">
                                @php
                                    $nextDir = (request('sort') === 'name' && request('dir') === 'asc') ? 'desc' : 'asc';
                                @endphp
                                <a href="{{ request()->fullUrlWithQuery(['sort' => 'name', 'dir' => $nextDir]) }}"
                                   class="group inline-flex items-center gap-1.5 hover:text-slate-900 transition-colors">
                                    <span>{{ __('admin.name') }}</span>
                                    <span class="rounded p-0.5 text-slate-400 group-hover:text-slate-600">
                                        @if(request('sort') === 'name')
                                            @if(request('dir') === 'desc')
                                                <svg class="w-3.5 h-3.5 text-brand-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
                                            @else
                                                <svg class="w-3.5 h-3.5 text-brand-600" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" /></svg>
                                            @endif
                                        @else
                                            <svg class="w-3.5 h-3.5 opacity-40 group-hover:opacity-100" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 15L12 18.75 15.75 15m-7.5-6L12 5.25 15.75 9" /></svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.email') }}</th>
                            @if ($showClientColumn)
                                <th scope="col" class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.role') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th scope="col" class="relative py-3.5 pl-3 pr-6 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($users as $user)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                {{-- User Column (Avatar + Name) --}}
                                <td class="py-4 pl-6 pr-3">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $user->avatar_url }}"
                                             alt="{{ $user->name }}"
                                             class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-100 shadow-2xs shrink-0">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm truncate flex items-center gap-1.5">
                                                <span>{{ $user->name }}</span>
                                                @if(auth()->id() === $user->id)
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-3xs font-semibold bg-brand-50 text-brand-700">You</span>
                                                @endif
                                            </div>
                                            @if($user->phone)
                                                <div class="text-2xs text-slate-400 mt-0.5">{{ $user->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Email Column --}}
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600 font-normal">
                                    <div class="flex items-center gap-1.5">
                                        <span>{{ $user->email }}</span>
                                        @if($user->hasVerifiedEmail())
                                            <svg class="w-4 h-4 text-brand-500 shrink-0" fill="currentColor" viewBox="0 0 20 20" title="Verified email">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                            </svg>
                                        @endif
                                    </div>
                                </td>

                                {{-- Client Column (super client, all clients view) --}}
                                @if ($showClientColumn)
                                    <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $user->client?->name ?? '—' }}</td>
                                @endif

                                {{-- Roles Column --}}
                                <td class="px-3 py-4">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user->roles as $role)
                                            @php
                                                $roleClasses = match($role->name) {
                                                    'super-admin' => 'bg-purple-50 text-purple-700 border-purple-200/80',
                                                    'admin' => 'bg-brand-50 text-brand-700 border-brand-200/80',
                                                    default => 'bg-slate-100 text-slate-700 border-slate-200',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $roleClasses }}">
                                                {{ $role->name }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">No role</span>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- Status Column --}}
                                <td class="px-3 py-4">
                                    @if ($user->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            {{ __('admin.active') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                            {{ __('admin.inactive') }}
                                        </span>
                                    @endif
                                </td>

                                {{-- Actions Column --}}
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap text-xs">
                                    <div class="inline-flex items-center gap-2">
                                        @can('users.update')
                                            <a href="{{ route('admin.users.edit', $user) }}"
                                               class="p-1.5 rounded-lg text-slate-500 hover:text-brand-600 hover:bg-brand-50 transition-colors"
                                               title="{{ __('admin.edit') }}">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                                </svg>
                                            </a>
                                        @endcan

                                        @can('users.delete')
                                            @if(auth()->id() !== $user->id)
                                                <form method="POST"
                                                      action="{{ route('admin.users.destroy', $user) }}"
                                                      class="inline"
                                                      onsubmit="return confirm('{{ __('admin.confirm') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition-colors"
                                                            title="{{ __('admin.delete') }}">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showClientColumn ? 6 : 5 }}" class="py-12 text-center">
                                    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 mb-3">
                                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />
                                        </svg>
                                    </div>
                                    <p class="text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</p>
                                    <p class="text-xs text-slate-400 mt-1">Try adjusting your keyword search or filter criteria.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION FOOTER --}}
            @if($users->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>