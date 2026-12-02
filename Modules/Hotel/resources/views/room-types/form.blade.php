@php
    $textareaClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.room-types.index'),
            'title' => ($roomType->exists ? __('admin.edit') : __('admin.new')).' '.__('hotel::hotel.room_type'),
        ])

        <form method="POST"
              action="{{ $roomType->exists ? route('admin.hotel.room-types.update', $roomType) : route('admin.hotel.room-types.store') }}"
              class="space-y-6">
            @csrf
            @if ($roomType->exists)
                @method('PUT')
            @endif

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.room_type_details') }}</h2>

                <div>
                    <x-input-label for="name" :value="__('admin.name')" />
                    <x-text-input id="name" name="name" type="text" required maxlength="100" :value="old('name', $roomType->name)" placeholder="Deluxe double" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="default_capacity" :value="__('hotel::hotel.default_capacity')" />
                        <x-text-input id="default_capacity" name="default_capacity" type="number" min="1" max="50" required :value="old('default_capacity', $roomType->default_capacity)" />
                        <x-input-error :messages="$errors->get('default_capacity')" />
                    </div>

                    <div>
                        <x-input-label for="default_daily_rate" :value="__('hotel::hotel.default_daily_rate')" />
                        <x-text-input id="default_daily_rate" name="default_daily_rate" type="number" min="0" step="0.01" required :value="old('default_daily_rate', $roomType->default_daily_rate)" />
                        <x-input-error :messages="$errors->get('default_daily_rate')" />
                    </div>
                </div>

                <div>
                    <x-input-label for="description" :value="__('hotel::hotel.description')" />
                    <textarea id="description" name="description" rows="3" class="{{ $textareaClass }}">{{ old('description', $roomType->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" />
                </div>

                <div class="pt-4 border-t border-slate-100">
                    @include('hotel::partials.toggle', [
                        'name' => 'is_active',
                        'label' => __('hotel::hotel.room_type_available'),
                        'checked' => old('is_active', $roomType->is_active),
                    ])
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.room-types.index')])
        </form>
    </div>
</x-app-layout>
