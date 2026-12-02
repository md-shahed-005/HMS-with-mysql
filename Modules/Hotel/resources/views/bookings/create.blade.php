@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $selectedRoomIds = array_map('intval', old('room_ids', $preselectedRoomIds));
@endphp

<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.bookings.index'),
            'title' => __('admin.new').' '.__('hotel::hotel.booking'),
            'intro' => __('hotel::hotel.new_booking_intro'),
        ])

        {{-- STEP 1: DATES (reloads the free-room list) --}}
        <form method="GET" action="{{ route('admin.hotel.bookings.create') }}" class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider mb-4">1. {{ __('hotel::hotel.dates') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <x-input-label for="search_check_in" :value="__('hotel::hotel.check_in')" />
                    <x-text-input id="search_check_in" name="check_in_date" type="date" :min="$today->format('Y-m-d')" :value="$checkIn->format('Y-m-d')" required />
                </div>
                <div>
                    <x-input-label for="search_check_out" :value="__('hotel::hotel.check_out')" />
                    <x-text-input id="search_check_out" name="check_out_date" type="date" :value="$checkOut?->format('Y-m-d')" />
                    <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.check_out_optional') }}</p>
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold">{{ __('hotel::hotel.find_free_rooms') }}</button>
            </div>
        </form>

        {{-- STEP 2 + 3: ROOMS AND BOARDER --}}
        <form method="POST" action="{{ route('admin.hotel.bookings.store') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="check_in_date" value="{{ $checkIn->format('Y-m-d') }}">
            <input type="hidden" name="check_out_date" value="{{ $checkOut?->format('Y-m-d') }}">

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">2. {{ __('hotel::hotel.pick_rooms') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $checkIn->format('d M Y') }} → {{ $checkOut?->format('d M Y') ?? __('hotel::hotel.open_stay') }}
                        · {{ trans_choice('hotel::hotel.free_rooms_count', $freeRooms->count(), ['count' => $freeRooms->count()]) }}
                    </p>
                </div>

                @if ($freeRooms->isEmpty())
                    <p class="rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-500">{{ __('hotel::hotel.no_free_rooms') }}</p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                        @foreach ($freeRooms as $room)
                            <label class="relative flex cursor-pointer flex-col rounded-xl border border-slate-200 p-3 hover:border-brand-300 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60">
                                <input type="checkbox" name="room_ids[]" value="{{ $room->id }}" class="absolute right-3 top-3 rounded border-slate-300 text-brand-600 focus:ring-brand-500" @checked(in_array($room->id, $selectedRoomIds, true))>
                                <span class="text-sm font-bold text-slate-900">{{ $room->room_number }}</span>
                                <span class="text-2xs text-slate-500">{{ $room->roomType?->name }} · {{ $room->capacity }} {{ __('hotel::hotel.guests') }}</span>
                                <span class="mt-1 text-xs font-semibold text-slate-800">{{ $currency }}{{ number_format((float) $room->effectiveDailyRate(), 2) }} <span class="font-normal text-slate-400">/ {{ __('hotel::hotel.day') }}</span></span>
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-input-error :messages="array_merge($errors->get('room_ids'), $errors->get('room_ids.*'), $errors->get('check_in_date'), $errors->get('check_out_date'))" />
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">3. {{ __('hotel::hotel.paying_boarder') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.paying_boarder_help') }}</p>
                </div>

                @include('hotel::partials.boarder-picker', ['pickerId' => 'primary-boarder'])

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="source" :value="__('hotel::hotel.source')" />
                        <select id="source" name="source" class="{{ $inputClass }}">
                            <option value=""></option>
                            @foreach ($sources as $source)
                                <option value="{{ $source->value }}" @selected(old('source') === $source->value)>{{ $source->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="notes" :value="__('hotel::hotel.notes')" />
                        <x-text-input id="notes" name="notes" type="text" :value="old('notes')" />
                    </div>
                </div>

                @can('payments.create')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4 border-t border-slate-100">
                        <div>
                            <x-input-label for="advance" :value="__('hotel::hotel.advance')" />
                            <x-text-input id="advance" name="advance" type="number" min="0" step="0.01" :value="old('advance', 0)" />
                            <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.advance_help') }}</p>
                        </div>
                        <div>
                            <x-input-label for="deposit" :value="__('hotel::hotel.deposit')" />
                            <x-text-input id="deposit" name="deposit" type="number" min="0" step="0.01" :value="old('deposit', 0)" />
                            <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.deposit_help', ['amount' => $currency.number_format((float) $defaultDeposit, 2)]) }}</p>
                        </div>
                    </div>
                @endcan

                @can('bookings.checkin')
                    @if ($checkIn->equalTo($today))
                        <div class="pt-4 border-t border-slate-100">
                            @include('hotel::partials.toggle', [
                                'name' => 'check_in_now',
                                'label' => __('hotel::hotel.check_in_now'),
                                'help' => __('hotel::hotel.check_in_now_help'),
                                'checked' => old('check_in_now', false),
                            ])
                        </div>
                    @endif
                @endcan
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.bookings.index')])
        </form>
    </div>
</x-app-layout>
