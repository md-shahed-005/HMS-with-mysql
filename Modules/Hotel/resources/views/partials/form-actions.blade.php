{{-- Cancel + save buttons at the bottom of a form. Expects: $cancelUrl. --}}
<div class="flex items-center justify-end gap-3 pt-4">
    <a href="{{ $cancelUrl }}"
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
