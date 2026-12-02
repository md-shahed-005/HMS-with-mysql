<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- BREADCRUMBS & HEADER --}}
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.clients.index') }}"
               class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors"
               title="Back to Clients list">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
            </a>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                    {{ $client->exists ? __('admin.edit') : __('admin.new') }} {{ __('admin.client') }}
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $client->exists
                        ? 'Update the company profile, branding and status.'
                        : 'Creates the company with its default roles (admin, manager, user) and its first admin account.' }}
                </p>
            </div>
        </div>

        <form method="POST"
              enctype="multipart/form-data"
              action="{{ $client->exists ? route('admin.clients.update', $client) : route('admin.clients.store') }}"
              class="space-y-6">
            @csrf
            @if ($client->exists)
                @method('PUT')
            @endif

            @include('admin.clients.partials.fields', ['client' => $client])

            {{-- STATUS --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs flex items-center justify-between gap-4">
                <div>
                    <span class="block text-sm font-bold text-slate-800">{{ __('admin.status') }}</span>
                    <span class="text-xs text-slate-500">
                        @if ($client->is_super)
                            The super client is always active.
                        @else
                            When switched off, none of this client's users can sign in.
                        @endif
                    </span>
                </div>

                <label class="relative inline-flex items-center {{ $client->is_super ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                    <input type="checkbox"
                           name="is_active"
                           value="1"
                           class="sr-only peer"
                           @disabled($client->is_super)
                           @checked(old('is_active', $client->exists ? $client->is_active : true))>
                    <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            {{-- FIRST ADMIN (create only) --}}
            @unless ($client->exists)
                <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('admin.first_admin') }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">This person gets the client's admin role and can then create the other users.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <x-input-label for="admin_name" :value="__('admin.name')" />
                            <x-text-input id="admin_name" name="admin_name" type="text" required :value="old('admin_name')" placeholder="Full name" />
                            <x-input-error :messages="$errors->get('admin_name')" />
                        </div>

                        <div>
                            <x-input-label for="admin_email" :value="__('admin.email')" />
                            <x-text-input id="admin_email" name="admin_email" type="email" required :value="old('admin_email')" placeholder="admin@company.com" />
                            <x-input-error :messages="$errors->get('admin_email')" />
                        </div>

                        <div>
                            <x-input-label for="admin_password" :value="__('admin.password')" />
                            <x-text-input id="admin_password" name="admin_password" type="password" required placeholder="Enter password" />
                            <x-input-error :messages="$errors->get('admin_password')" />
                        </div>

                        <div>
                            <x-input-label for="admin_password_confirmation" value="Confirm Password" />
                            <x-text-input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required placeholder="Repeat password" />
                        </div>
                    </div>
                </div>
            @endunless

            {{-- ACTIONS --}}
            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.clients.index') }}"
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
