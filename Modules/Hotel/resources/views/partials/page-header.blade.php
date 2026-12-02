{{-- List page title, count badge and "new" button. Expects: $title, $intro, $count; optional $createUrl, $createPermission. --}}
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $title }}</h1>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200/80">
                {{ number_format($count) }}
            </span>
        </div>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">{{ $intro }}</p>
    </div>

    @isset($createUrl)
        @can($createPermission)
            <a href="{{ $createUrl }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30 transition-all hover:scale-[1.02] active:scale-[0.98]">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>{{ __('admin.new') }} {{ $title }}</span>
            </a>
        @endcan
    @endisset
</div>
