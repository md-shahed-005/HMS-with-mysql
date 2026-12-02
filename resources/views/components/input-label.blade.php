@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-xs text-slate-700 tracking-wide uppercase mb-1.5']) }}>
    {{ $value ?? $slot }}
</label>
