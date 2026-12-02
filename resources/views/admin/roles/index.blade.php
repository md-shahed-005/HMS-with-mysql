<x-app-layout>
    <div class="space-y-6">
        {{-- PAGE HEADER & ACTIONS --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.roles') }}</h1>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                        {{ $roles->count() }} roles
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Manage role-based access control (RBAC), permission matrices, and security privileges.
                </p>
            </div>

            <a href="{{ route('admin.roles.create') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30 transition-all hover:scale-[1.02] active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('admin.new') }} {{ __('admin.roles') }}</span>
            </a>
        </div>

        {{-- ROLES CARDS GRID --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach ($roles as $role)
                @php
                    $isSuper = $role->name === 'super-admin';
                    $isProtected = $isSuper;
                @endphp
                <div class="group relative flex flex-col justify-between overflow-hidden rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs hover:shadow-md hover:border-brand-200 transition-all duration-200">
                    <div>
                        {{-- Top Badge / Shield --}}
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex h-11 w-11 items-center justify-center rounded-xl {{ $isSuper ? 'bg-purple-50 text-purple-600' : 'bg-brand-50 text-brand-600' }} group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                                </svg>
                            </div>

                            @if($isSuper)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-2xs font-bold bg-purple-50 text-purple-700 border border-purple-200">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" /></svg>
                                    System Protected
                                </span>
                            @elseif($isProtected)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-3xs font-semibold bg-slate-100 text-slate-600">
                                    Core Tier
                                </span>
                            @endif
                        </div>

                        {{-- Role Name --}}
                        <h3 class="text-lg font-bold text-slate-900 tracking-tight capitalize">
                            {{ str_replace('-', ' ', $role->name) }}
                        </h3>
                        <p class="text-xs text-slate-500 font-mono mt-0.5">{{ $role->name }}</p>
                        @if ($showClientName)
                            <p class="mt-1 text-2xs font-semibold uppercase tracking-wider text-brand-700">{{ $role->client?->name }}</p>
                        @endif

                        {{-- Stats Chips --}}
                        <div class="mt-5 grid grid-cols-2 gap-3 py-3 px-3.5 rounded-xl bg-slate-50/80 border border-slate-100 text-xs">
                            <div>
                                <span class="text-slate-400 block text-3xs uppercase font-bold tracking-wider">Assigned</span>
                                <span class="font-extrabold text-slate-800 text-sm">{{ $role->users_count }} users</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block text-3xs uppercase font-bold tracking-wider">{{ __('admin.permissions') }}</span>
                                <span class="font-extrabold text-slate-800 text-sm">
                                    {{ $isSuper ? 'All (Root)' : $role->permissions_count . ' granted' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Actions Footer --}}
                    <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-between">
                        @if($isSuper)
                            <span class="text-2xs text-slate-400 italic">Protected from modifications</span>
                        @else
                            <a href="{{ route('admin.roles.edit', $role) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                                </svg>
                                <span>{{ __('admin.edit') }}</span>
                            </a>

                            @unless($isProtected || $role->users_count > 0)
                                <form method="POST"
                                      action="{{ route('admin.roles.destroy', $role) }}"
                                      onsubmit="return confirm('{{ __('admin.confirm') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 text-xs font-medium text-rose-600 hover:text-rose-700 hover:underline">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                                        </svg>
                                        <span>{{ __('admin.delete') }}</span>
                                    </button>
                                </form>
                            @else
                                <span class="text-3xs text-slate-400" title="The super-admin role and roles with assigned users cannot be deleted">Locked</span>
                            @endunless
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>