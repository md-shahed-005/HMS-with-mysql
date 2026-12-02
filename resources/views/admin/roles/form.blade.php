<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- BREADCRUMBS & HEADER --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.roles.index') }}"
                   class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors"
                   title="Back to Roles list">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                </a>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                        {{ $role->exists ? __('admin.edit') : __('admin.new') }} {{ __('admin.roles') }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $role->exists ? 'Modify role name and grant or revoke specific granular permissions.' : 'Define a new security tier and configure authorized operations.' }}
                    </p>
                    <p class="mt-1 text-2xs font-semibold uppercase tracking-wider text-brand-700">
                        {{ __('admin.client') }}: {{ $client->name }}
                    </p>
                </div>
            </div>
        </div>

        {{-- ROLE FORM --}}
        <form method="POST"
              action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
              class="space-y-6">
            @csrf
            @if ($role->exists)
                @method('PUT')
            @endif

            {{-- ROLE BASICS CARD --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Role Information</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Define a unique identifier slug for this access tier.</p>
                </div>

                <div class="max-w-md">
                    <x-input-label for="name" :value="__('admin.name')" />
                    <x-text-input id="name"
                                  name="name"
                                  type="text"
                                  required
                                  :value="old('name', $role->name)"
                                  placeholder="e.g. editor, support-agent" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
            </div>

            {{-- PERMISSION GROUPS MATRIX --}}
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 tracking-tight">{{ __('admin.permissions') }} Matrix</h2>
                        <p class="text-xs text-slate-500">Enable or disable specific capabilities by module.</p>
                    </div>
                </div>

                @php
                    $current = old('permissions', $role->exists ? $role->permissions->pluck('name')->all() : []);
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach ($permissions as $group => $items)
                        <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex flex-col justify-between"
                             x-data="{
                                 allChecked: false,
                                 toggleAll() {
                                     const boxes = $el.querySelectorAll('input[type=checkbox]');
                                     this.allChecked = !this.allChecked;
                                     boxes.forEach(b => b.checked = this.allChecked);
                                 }
                             }">
                            <div>
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-7 w-7 rounded-lg bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-xs capitalize">
                                            {{ substr($group, 0, 1) }}
                                        </div>
                                        <h3 class="font-bold text-sm text-slate-800 capitalize">{{ $group }}</h3>
                                    </div>

                                    <button type="button"
                                            @click="toggleAll"
                                            class="text-3xs font-bold uppercase tracking-wider text-brand-600 hover:text-brand-800 bg-brand-50/70 hover:bg-brand-100/70 px-2 py-1 rounded-md transition-colors">
                                        Toggle All
                                    </button>
                                </div>

                                <div class="space-y-2">
                                    @foreach ($items as $p)
                                        <label class="flex items-start gap-3 p-2 rounded-xl hover:bg-slate-50 border border-transparent hover:border-slate-200/60 cursor-pointer transition-colors">
                                            <input type="checkbox"
                                                   name="permissions[]"
                                                   value="{{ $p->name }}"
                                                   @checked(in_array($p->name, $current, true))
                                                   class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 mt-0.5">
                                            <div class="text-xs">
                                                <span class="font-semibold text-slate-800 block">{{ $p->name }}</span>
                                                <span class="text-3xs text-slate-400 capitalize">{{ str_replace(['.', '_'], ' ', $p->name) }}</span>
                                            </div>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- ACTION BUTTONS --}}
            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('admin.roles.index') }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 text-xs font-semibold shadow-2xs transition-colors">
                    {{ __('admin.cancel') }}
                </a>

                <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30 transition-all hover:scale-[1.01] active:scale-[0.99]">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                    <span>{{ __('admin.save') }}</span>
                </button>
            </div>
        </form>
    </div>
</x-app-layout>