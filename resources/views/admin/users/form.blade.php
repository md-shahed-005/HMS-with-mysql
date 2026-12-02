<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- BREADCRUMBS & HEADER --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.users.index') }}"
                   class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors"
                   title="Back to Users list">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                    </svg>
                </a>
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                        {{ $user->exists ? __('admin.edit') : __('admin.new') }} {{ __('admin.users') }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $user->exists ? 'Update profile information, security credentials, and access role.' : 'Create a new user profile with role permissions and credentials.' }}
                    </p>
                </div>
            </div>
        </div>

        {{-- FORM CONTAINER --}}
        <form method="POST"
              enctype="multipart/form-data"
              action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}"
              x-data="{
                  avatarPreview: '{{ $user->avatar_url }}',
                  handleAvatar(e) {
                      const file = e.target.files[0];
                      if (file) {
                          this.avatarPreview = URL.createObjectURL(file);
                      }
                  }
              }"
              class="space-y-6">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            {{-- SECTION 1: PERSONAL INFORMATION & AVATAR --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Account Details</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Basic profile identity and contact information.</p>
                </div>

                <!-- Avatar Upload with Preview -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-5 p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                    <div class="relative shrink-0">
                        <img :src="avatarPreview"
                             alt="Avatar Preview"
                             class="h-20 w-20 rounded-full object-cover ring-4 ring-white shadow-md">
                    </div>
                    <div class="space-y-1.5 flex-1">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">Profile Photo</label>
                        <p class="text-xs text-slate-500">Upload a PNG, JPG, or WEBP image up to 2MB.</p>
                        <div class="mt-2 flex items-center gap-3">
                            <label for="avatar"
                                   class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-400 shadow-2xs transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                                <span>Choose Image</span>
                            </label>
                            <input id="avatar"
                                   name="avatar"
                                   type="file"
                                   accept="image/*"
                                   @change="handleAvatar"
                                   class="hidden">
                        </div>
                        <x-input-error :messages="$errors->get('avatar')" />
                    </div>
                </div>

                <!-- Identity Fields Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="name" :value="__('admin.name')" />
                        <x-text-input id="name"
                                      name="name"
                                      type="text"
                                      required
                                      :value="old('name', $user->name)"
                                      placeholder="Full Name" />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="email" :value="__('admin.email')" />
                        <x-text-input id="email"
                                      name="email"
                                      type="email"
                                      required
                                      :value="old('email', $user->email)"
                                      placeholder="name@example.com" />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="phone" :value="__('admin.phone')" />
                        <x-text-input id="phone"
                                      name="phone"
                                      type="tel"
                                      :value="old('phone', $user->phone)"
                                      placeholder="+1 (555) 000-0000" />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>
                </div>
            </div>

            {{-- SECTION 2: ACCESS & ROLE ASSIGNMENT --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Access & Localization</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Determine user authorization role, language preferences, and active status.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="role" :value="__('admin.role')" />
                        <select id="role"
                                name="role"
                                class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                            @foreach ($roles as $r)
                                <option value="{{ $r }}" @selected(old('role', $user->roles->first()?->name) === $r)>
                                    {{ $r }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('role')" />
                    </div>

                    <div>
                        <x-input-label for="locale" value="Preferred Language" />
                        <select id="locale"
                                name="locale"
                                class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                            @foreach (config('app.supported_locales', ['en' => 'English', 'bn' => 'বাংলা']) as $code => $label)
                                <option value="{{ $code }}" @selected(old('locale', $user->locale ?? 'en') === $code)>
                                    {{ $label }} ({{ strtoupper($code) }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('locale')" />
                    </div>
                </div>

                {{-- Status Toggle --}}
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <div>
                        <span class="block text-sm font-bold text-slate-800">Account Status</span>
                        <span class="text-xs text-slate-500">Allow this user to authenticate and access their dashboard.</span>
                    </div>

                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox"
                               name="is_active"
                               value="1"
                               class="sr-only peer"
                               @checked(old('is_active', $user->exists ? $user->is_active : true))>
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                    </label>
                </div>
            </div>

            {{-- SECTION 3: CREDENTIALS & SECURITY --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Security & Password</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $user->exists ? 'Leave blank to retain current password.' : 'Set initial password for account access.' }}
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="password" :value="__('admin.password')" />
                        <x-text-input id="password"
                                      name="password"
                                      type="password"
                                      :required="!$user->exists"
                                      placeholder="{{ $user->exists ? '••••••••' : 'Enter password' }}" />
                        <x-input-error :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" value="Confirm Password" />
                        <x-text-input id="password_confirmation"
                                      name="password_confirmation"
                                      type="password"
                                      :required="!$user->exists"
                                      placeholder="{{ $user->exists ? '••••••••' : 'Repeat password' }}" />
                        <x-input-error :messages="$errors->get('password_confirmation')" />
                    </div>
                </div>
            </div>

            {{-- ACTIONS FOOTER --}}
            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('admin.users.index') }}"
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