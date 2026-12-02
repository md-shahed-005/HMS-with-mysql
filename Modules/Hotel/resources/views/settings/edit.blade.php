@php
    $textareaClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.hotel_settings') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.settings_intro') }}</p>
        </div>

        <form method="POST" action="{{ route('admin.hotel.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- BILLING DAY --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.billing_day') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="day_change_time" :value="__('hotel::hotel.day_change_time')" />
                        <x-text-input id="day_change_time" name="day_change_time" type="time" required :value="old('day_change_time', substr($setting->day_change_time, 0, 5))" />
                        <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.day_change_time_help') }}</p>
                        <x-input-error :messages="$errors->get('day_change_time')" />
                    </div>

                    <div>
                        <x-input-label for="currency_symbol" :value="__('hotel::hotel.currency_symbol')" />
                        <x-text-input id="currency_symbol" name="currency_symbol" type="text" required maxlength="5" :value="old('currency_symbol', $setting->currency_symbol)" />
                        <x-input-error :messages="$errors->get('currency_symbol')" />
                    </div>
                </div>
            </div>

            {{-- VAT AND SERVICE CHARGE --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.taxes') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.taxes_help') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        @include('hotel::partials.toggle', ['name' => 'vat_enabled', 'label' => __('hotel::hotel.vat_enabled'), 'checked' => old('vat_enabled', $setting->vat_enabled)])
                        <div>
                            <x-input-label for="vat_percent" :value="__('hotel::hotel.vat_percent')" />
                            <x-text-input id="vat_percent" name="vat_percent" type="number" min="0" max="100" step="0.01" required :value="old('vat_percent', $setting->vat_percent)" />
                            <x-input-error :messages="$errors->get('vat_percent')" />
                        </div>
                    </div>

                    <div class="space-y-4">
                        @include('hotel::partials.toggle', ['name' => 'service_charge_enabled', 'label' => __('hotel::hotel.service_charge_enabled'), 'checked' => old('service_charge_enabled', $setting->service_charge_enabled)])
                        <div>
                            <x-input-label for="service_charge_percent" :value="__('hotel::hotel.service_charge_percent')" />
                            <x-text-input id="service_charge_percent" name="service_charge_percent" type="number" min="0" max="100" step="0.01" required :value="old('service_charge_percent', $setting->service_charge_percent)" />
                            <x-input-error :messages="$errors->get('service_charge_percent')" />
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    @include('hotel::partials.toggle', ['name' => 'vat_on_service_charge', 'label' => __('hotel::hotel.vat_on_service_charge'), 'checked' => old('vat_on_service_charge', $setting->vat_on_service_charge)])
                </div>
            </div>

            {{-- DEPOSIT, STOCK, FOOTER --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.deposit_and_stock') }}</h2>

                <div class="md:w-1/2">
                    <x-input-label for="default_security_deposit" :value="__('hotel::hotel.default_security_deposit')" />
                    <x-text-input id="default_security_deposit" name="default_security_deposit" type="number" min="0" step="0.01" required :value="old('default_security_deposit', $setting->default_security_deposit)" />
                    <x-input-error :messages="$errors->get('default_security_deposit')" />
                </div>

                @include('hotel::partials.toggle', ['name' => 'allow_negative_stock', 'label' => __('hotel::hotel.allow_negative_stock'), 'checked' => old('allow_negative_stock', $setting->allow_negative_stock)])

                <div>
                    <x-input-label for="invoice_footer" :value="__('hotel::hotel.invoice_footer')" />
                    <textarea id="invoice_footer" name="invoice_footer" rows="3" maxlength="1000" class="{{ $textareaClass }}">{{ old('invoice_footer', $setting->invoice_footer) }}</textarea>
                    <x-input-error :messages="$errors->get('invoice_footer')" />
                </div>
            </div>

            {{-- SMS --}}
            <div id="sms" class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.sms') }}</h2>
                        <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.sms_settings_help') }}</p>
                    </div>
                    <a href="{{ route('admin.hotel.sms-templates.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('hotel::hotel.sms_templates') }} →</a>
                </div>

                @include('hotel::partials.toggle', ['name' => 'sms_enabled', 'label' => __('hotel::hotel.sms_enabled'), 'checked' => old('sms_enabled', $setting->sms_enabled)])

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <x-input-label for="sms_driver" :value="__('hotel::hotel.sms_driver')" />
                        <select id="sms_driver" name="sms_driver" class="{{ $textareaClass }}">
                            @foreach (array_keys(config('hotel.sms_drivers', [])) as $driver)
                                <option value="{{ $driver }}" @selected(old('sms_driver', $setting->sms_driver ?? 'log') === $driver)>{{ $driver }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('sms_driver')" />
                    </div>
                    <div>
                        <x-input-label for="sms_sender_id" :value="__('hotel::hotel.sms_sender_id')" />
                        <x-text-input id="sms_sender_id" name="sms_sender_id" type="text" maxlength="20" :value="old('sms_sender_id', $setting->sms_sender_id)" />
                        <x-input-error :messages="$errors->get('sms_sender_id')" />
                    </div>
                    <div>
                        <x-input-label for="sms_api_key" :value="__('hotel::hotel.sms_api_key')" />
                        <x-text-input id="sms_api_key" name="sms_api_key" type="password" autocomplete="off" :placeholder="filled($setting->sms_credentials) ? '••••••••' : ''" />
                        <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.sms_api_key_help') }}</p>
                        <x-input-error :messages="$errors->get('sms_api_key')" />
                    </div>
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.dashboard')])
        </form>
    </div>
</x-app-layout>
