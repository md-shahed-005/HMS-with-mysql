{{-- Back arrow + form title. Expects: $backUrl, $title; optional $intro. --}}
<div class="flex items-center gap-3">
    <a href="{{ $backUrl }}"
       class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
        </svg>
    </a>
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $title }}</h1>
        @isset($intro)
            <p class="text-xs text-slate-500 mt-0.5">{{ $intro }}</p>
        @endisset
    </div>
</div>
