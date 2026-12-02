<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('Profile') }}</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Manage your personal account settings, contact email, avatar, and security credentials.
            </p>
        </div>

        {{-- PROFILE INFORMATION CARD --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            <div class="max-w-2xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        {{-- UPDATE PASSWORD CARD --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-6 sm:p-8 shadow-xs">
            <div class="max-w-2xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        {{-- DANGER ZONE: DELETE ACCOUNT --}}
        <div class="rounded-2xl bg-rose-50/50 border border-rose-200/70 p-6 sm:p-8 shadow-xs">
            <div class="max-w-2xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
