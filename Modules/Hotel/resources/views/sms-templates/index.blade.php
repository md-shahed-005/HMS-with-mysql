<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.sms_templates') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.sms_templates_intro') }}</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('admin.hotel.sms-logs.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700">{{ __('hotel::hotel.sms_logs') }}</a>
                <a href="{{ route('admin.hotel.settings.edit') }}#sms" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700">{{ __('hotel::hotel.sms_settings') }}</a>
            </div>
        </div>

        <div class="rounded-2xl border p-4 text-sm {{ $setting->sms_enabled ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800' }}">
            {{ $setting->sms_enabled ? __('hotel::hotel.sms_on', ['driver' => $setting->sms_driver ?: 'log']) : __('hotel::hotel.sms_off') }}
        </div>

        <div class="space-y-3">
            @foreach ($templates as $template)
                @php($size = $renderer->measure($template->body))
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">{{ $template->event->label() }}</h2>
                            <span class="px-2 py-0.5 rounded-full text-3xs font-bold uppercase {{ $template->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $template->is_active ? __('admin.active') : __('admin.inactive') }}
                            </span>
                        </div>
                        <p class="mt-1 text-sm text-slate-700 whitespace-pre-line">{{ $template->body }}</p>
                        <p class="mt-1 text-2xs text-slate-400">{{ __('hotel::hotel.sms_size', ['chars' => $size['characters'], 'parts' => $size['parts']]) }}@if ($size['unicode']) · Unicode @endif</p>
                    </div>
                    <a href="{{ route('admin.hotel.sms-templates.edit', $template) }}" class="shrink-0 px-3 py-1.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('admin.edit') }}</a>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
