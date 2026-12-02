<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 active:bg-slate-100 border border-slate-200 text-slate-700 hover:text-slate-900 font-medium text-sm rounded-lg shadow-2xs hover:border-slate-300 transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-slate-400/20 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed']) }}>
    {{ $slot }}
</button>
