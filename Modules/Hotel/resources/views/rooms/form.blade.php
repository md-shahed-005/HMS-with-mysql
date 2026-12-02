@php
    $selectClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $selectedFeatures = old('features', $room->features ?? []);
@endphp

<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.rooms.index'),
            'title' => ($room->exists ? __('admin.edit') : __('admin.new')).' '.__('hotel::hotel.room'),
        ])

        @if ($roomTypes->isEmpty())
            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                {{ __('hotel::hotel.no_room_types_yet') }}
                @can('rooms.manage')
                    <a href="{{ route('admin.hotel.room-types.create') }}" class="font-bold underline">{{ __('admin.new') }} {{ __('hotel::hotel.room_type') }}</a>
                @endcan
            </div>
        @endif

        <form method="POST"
              enctype="multipart/form-data"
              action="{{ $room->exists ? route('admin.hotel.rooms.update', $room) : route('admin.hotel.rooms.store') }}"
              class="space-y-6">
            @csrf
            @if ($room->exists)
                @method('PUT')
            @endif

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.room_details') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="room_number" :value="__('hotel::hotel.room_number')" />
                        <x-text-input id="room_number" name="room_number" type="text" required maxlength="20" :value="old('room_number', $room->room_number)" placeholder="101" />
                        <x-input-error :messages="$errors->get('room_number')" />
                    </div>

                    <div>
                        <x-input-label for="room_type_id" :value="__('hotel::hotel.room_type')" />
                        <select id="room_type_id" name="room_type_id" required class="{{ $selectClass }}">
                            <option value=""></option>
                            @foreach ($roomTypes as $roomType)
                                <option value="{{ $roomType->id }}" @selected((string) old('room_type_id', $room->room_type_id) === (string) $roomType->id)>
                                    {{ $roomType->name }} ({{ $roomType->default_capacity }} {{ __('hotel::hotel.guests') }}, {{ number_format((float) $roomType->default_daily_rate, 2) }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('room_type_id')" />
                    </div>

                    <div>
                        <x-input-label for="block" :value="__('hotel::hotel.block')" />
                        <x-text-input id="block" name="block" type="text" maxlength="50" :value="old('block', $room->block)" placeholder="A" />
                        <x-input-error :messages="$errors->get('block')" />
                    </div>

                    <div>
                        <x-input-label for="floor" :value="__('hotel::hotel.floor')" />
                        <x-text-input id="floor" name="floor" type="text" maxlength="20" :value="old('floor', $room->floor)" placeholder="1" />
                        <x-input-error :messages="$errors->get('floor')" />
                    </div>

                    <div>
                        <x-input-label for="status" :value="__('admin.status')" />
                        <select id="status" name="status" required class="{{ $selectClass }}">
                            @foreach ($statuses as $status)
                                <option value="{{ $status->value }}" @selected(old('status', $room->status?->value ?? 'active') === $status->value)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('status')" />
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.rate_and_capacity') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.leave_blank_for_type_default') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="capacity" :value="__('hotel::hotel.capacity')" />
                        <x-text-input id="capacity" name="capacity" type="number" min="1" max="50" :value="old('capacity', $room->exists ? $room->capacity : null)" />
                        <x-input-error :messages="$errors->get('capacity')" />
                    </div>

                    <div>
                        <x-input-label for="daily_rate" :value="__('hotel::hotel.daily_rate')" />
                        <x-text-input id="daily_rate" name="daily_rate" type="number" min="0" step="0.01" :value="old('daily_rate', $room->daily_rate)" />
                        <x-input-error :messages="$errors->get('daily_rate')" />
                    </div>
                </div>

                <div>
                    <x-input-label :value="__('hotel::hotel.features')" />
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                        @foreach ($features as $feature)
                            <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 cursor-pointer">
                                <input type="checkbox" name="features[]" value="{{ $feature }}" class="rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(in_array($feature, $selectedFeatures, true))>
                                <span>{{ __('hotel::hotel.feature.'.$feature) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('features.*')" />
                </div>

                <div>
                    <x-input-label for="notes" :value="__('hotel::hotel.notes')" />
                    <textarea id="notes" name="notes" rows="3" class="{{ $selectClass }}">{{ old('notes', $room->notes) }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" />
                </div>
            </div>

            @include('hotel::rooms.partials.media-fields')

            @include('hotel::partials.form-actions', ['cancelUrl' => $room->exists ? route('admin.hotel.rooms.show', $room) : route('admin.hotel.rooms.index')])
        </form>
    </div>
</x-app-layout>
