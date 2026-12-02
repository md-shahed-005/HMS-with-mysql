<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        {{-- PAGE HEADER --}}
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('admin.settings') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Company profile and branding for <span class="font-semibold text-slate-700">{{ $client->name }}</span>.
                The logo and primary color apply to every user of this client.
            </p>
        </div>

        {{-- SETTINGS FORM --}}
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.settings.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('admin.clients.partials.fields', ['client' => $client])

            {{-- SUBMIT BUTTON --}}
            <div class="flex items-center justify-end gap-3 pt-2">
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
