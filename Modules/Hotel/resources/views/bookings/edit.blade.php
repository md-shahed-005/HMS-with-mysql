@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $checkInLocked = $booking->status === \Modules\Hotel\Enums\BookingStatus::CheckedIn;
@endphp

<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.bookings.show', $booking),
            'title' => __('admin.edit').' '.$booking->booking_no,
            'intro' => __('hotel::hotel.edit_booking_intro'),
        ])

        <form method="POST" action="{{ route('admin.hotel.bookings.update', $booking) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="check_in_date" :value="__('hotel::hotel.check_in')" />
                        @if ($checkInLocked)
                            <input type="hidden" name="check_in_date" value="{{ $booking->check_in_date->format('Y-m-d') }}">
                        @endif
                        <x-text-input id="check_in_date" name="check_in_date" type="date" required :disabled="$checkInLocked" :value="old('check_in_date', $booking->check_in_date->format('Y-m-d'))" />
                        <x-input-error :messages="$errors->get('check_in_date')" />
                    </div>

                    <div>
                        <x-input-label for="check_out_date" :value="__('hotel::hotel.check_out')" />
                        <x-text-input id="check_out_date" name="check_out_date" type="date" :value="old('check_out_date', $booking->check_out_date?->format('Y-m-d'))" />
                        <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.check_out_optional') }}</p>
                        <x-input-error :messages="$errors->get('check_out_date')" />
                    </div>

                    <div>
                        <x-input-label for="source" :value="__('hotel::hotel.source')" />
                        <select id="source" name="source" class="{{ $inputClass }}">
                            <option value=""></option>
                            @foreach ($sources as $source)
                                <option value="{{ $source->value }}" @selected(old('source', $booking->source?->value) === $source->value)>{{ $source->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <x-input-label for="notes" :value="__('hotel::hotel.notes')" />
                    <textarea id="notes" name="notes" rows="3" class="{{ $inputClass }}">{{ old('notes', $booking->notes) }}</textarea>
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.bookings.show', $booking)])
        </form>
    </div>
</x-app-layout>
