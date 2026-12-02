{{-- Client profile & branding fields. Expects $client (App\Models\Client). Used by settings/edit and clients/form. --}}
@php
    $timezones = [
        'UTC' => '(UTC+00:00) UTC',
        'Asia/Dhaka' => '(UTC+06:00) Dhaka, Bangladesh',
        'Asia/Kolkata' => '(UTC+05:30) New Delhi, Mumbai, India',
        'Asia/Dubai' => '(UTC+04:00) Dubai, UAE',
        'Asia/Singapore' => '(UTC+08:00) Singapore',
        'Asia/Tokyo' => '(UTC+09:00) Tokyo, Japan',
        'Europe/London' => '(UTC+00:00) London, United Kingdom',
        'Europe/Paris' => '(UTC+01:00) Paris, France',
        'Europe/Berlin' => '(UTC+01:00) Berlin, Germany',
        'America/New_York' => '(UTC-05:00) Eastern Time (US & Canada)',
        'America/Chicago' => '(UTC-06:00) Central Time (US & Canada)',
        'America/Denver' => '(UTC-07:00) Mountain Time (US & Canada)',
        'America/Los_Angeles' => '(UTC-08:00) Pacific Time (US & Canada)',
        'Australia/Sydney' => '(UTC+10:00) Sydney, Australia',
    ];
    $currentTimezone = old('timezone', $client->timezone ?? 'Asia/Dhaka');
    if (! array_key_exists($currentTimezone, $timezones)) {
        $timezones[$currentTimezone] = $currentTimezone;
    }
    $currentColor = old('primary_color', $client->primary_color ?? \App\Support\BrandPalette::DEFAULT_COLOR);
@endphp

{{-- SECTION: BRANDING --}}
<div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6"
     x-data="{
         logoPreview: @js($client->logo_url ?? ''),
         logoName: '',
         logoTooLarge: false,
         color: @js($currentColor),
         handleLogo(e) {
             const file = e.target.files[0];
             if (! file) {
                 return;
             }
             this.logoName = file.name;
             this.logoTooLarge = file.size > 2 * 1024 * 1024;
             this.logoPreview = URL.createObjectURL(file);
         }
     }">
    <div>
        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('admin.branding') }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">Logo and primary color shown in the sidebar, buttons and links for this client's users.</p>
    </div>

    {{-- Logo Upload with Live Preview --}}
    <div class="p-4 rounded-xl bg-slate-50/70 border border-slate-100 flex flex-col sm:flex-row sm:items-center gap-5">
        <div class="relative shrink-0">
            <template x-if="logoPreview">
                <img :src="logoPreview"
                     alt="Logo preview"
                     class="h-16 w-auto max-w-[180px] object-contain rounded-lg p-2 bg-white ring-1 ring-slate-200 shadow-2xs">
            </template>
            <template x-if="!logoPreview">
                <div class="flex h-16 w-28 items-center justify-center rounded-lg bg-slate-200/70 border border-dashed border-slate-300 text-slate-400 text-xs font-semibold">
                    No Logo
                </div>
            </template>
        </div>

        <div class="space-y-1 flex-1">
            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">{{ __('admin.logo') }}</label>
            <p class="text-xs text-slate-500">PNG, JPG or WEBP up to 2MB. Recommended size: 240x60.</p>
            <div class="mt-2 flex items-center gap-3">
                <label for="logo"
                       class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 shadow-2xs transition-colors">
                    <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>{{ $client->logo ? 'Change Logo' : 'Choose Logo' }}</span>
                </label>
                <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" @change="handleLogo" class="hidden">
                <span x-show="logoName" x-cloak class="text-xs text-slate-600 truncate max-w-[14rem]" x-text="logoName"></span>
            </div>
            <p x-show="logoName && ! logoTooLarge" x-cloak class="text-xs font-semibold text-amber-700">
                Not saved yet. Click "{{ __('admin.save') }}" below to upload it.
            </p>
            <p x-show="logoTooLarge" x-cloak class="text-xs font-semibold text-rose-600">
                This file is larger than 2MB and will be rejected. Please choose a smaller image.
            </p>
            <x-input-error :messages="$errors->get('logo')" />
        </div>
    </div>

    {{-- Primary Color --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <x-input-label for="primary_color" :value="__('admin.primary_color')" />
            <div class="mt-1 flex items-center gap-3">
                <input type="color"
                       x-model="color"
                       aria-label="{{ __('admin.primary_color') }}"
                       class="h-10 w-14 cursor-pointer rounded-lg border border-slate-300 bg-white p-1 shadow-2xs">
                <x-text-input id="primary_color"
                              name="primary_color"
                              type="text"
                              required
                              maxlength="7"
                              x-model="color"
                              class="font-mono uppercase"
                              placeholder="#4F46E5" />
            </div>
            <x-input-error :messages="$errors->get('primary_color')" />
        </div>

        <div>
            <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Preview</span>
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center px-4 py-2 rounded-xl text-white text-xs font-bold shadow-sm" :style="`background-color: ${color}`">
                    {{ __('admin.save') }}
                </span>
                <span class="text-sm font-semibold" :style="`color: ${color}`">Link color</span>
            </div>
        </div>
    </div>
</div>

{{-- SECTION: COMPANY PROFILE --}}
<div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6">
    <div>
        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('admin.company_profile') }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">Company name and contact details.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <x-input-label for="name" :value="__('admin.name')" />
            <x-text-input id="name" name="name" type="text" required :value="old('name', $client->name)" placeholder="Company name" />
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="contact_person" :value="__('admin.contact_person')" />
            <x-text-input id="contact_person" name="contact_person" type="text" :value="old('contact_person', $client->contact_person)" placeholder="Full name" />
            <x-input-error :messages="$errors->get('contact_person')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('admin.email')" />
            <x-text-input id="email" name="email" type="email" :value="old('email', $client->email)" placeholder="info@company.com" />
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-input-label for="phone" :value="__('admin.phone')" />
            <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $client->phone)" placeholder="+880 1XXX-XXXXXX" />
            <x-input-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-input-label for="website" :value="__('admin.website')" />
            <x-text-input id="website" name="website" type="url" :value="old('website', $client->website)" placeholder="https://company.com" />
            <x-input-error :messages="$errors->get('website')" />
        </div>

        <div class="md:col-span-2">
            <x-input-label for="address" :value="__('admin.address')" />
            <textarea id="address"
                      name="address"
                      rows="3"
                      class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10"
                      placeholder="Street, city, country">{{ old('address', $client->address) }}</textarea>
            <x-input-error :messages="$errors->get('address')" />
        </div>

        <div>
            <x-input-label for="timezone" :value="__('admin.timezone')" />
            <select id="timezone"
                    name="timezone"
                    class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                @foreach ($timezones as $tzValue => $tzLabel)
                    <option value="{{ $tzValue }}" @selected($currentTimezone === $tzValue)>{{ $tzLabel }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('timezone')" />
        </div>
    </div>
</div>
