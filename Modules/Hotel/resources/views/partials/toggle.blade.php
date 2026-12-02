{{-- On/off switch. Expects: $name, $label, $checked; optional $help. --}}
<div class="flex items-center justify-between gap-4">
    <div>
        <span class="block text-sm font-bold text-slate-800">{{ $label }}</span>
        @isset($help)
            <span class="text-xs text-slate-500">{{ $help }}</span>
        @endisset
    </div>

    <label class="relative inline-flex items-center cursor-pointer shrink-0">
        <input type="checkbox" name="{{ $name }}" value="1" class="sr-only peer" @checked($checked)>
        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
    </label>
</div>
