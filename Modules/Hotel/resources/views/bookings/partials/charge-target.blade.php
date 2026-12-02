{{-- Optional room and boarder a charge is for. Expects: $activeSpans, $occupantOptions. --}}
<div class="col-span-2 md:col-span-3 grid grid-cols-2 gap-3">
    <select name="booking_room_id" class="rounded-lg border-slate-300 py-1.5 text-xs text-slate-600">
        <option value="">{{ __('hotel::hotel.for_room_optional') }}</option>
        @foreach ($activeSpans as $span)
            <option value="{{ $span->id }}">{{ __('hotel::hotel.room') }} {{ $span->room?->room_number }}</option>
        @endforeach
    </select>
    <select name="boarder_id" class="rounded-lg border-slate-300 py-1.5 text-xs text-slate-600">
        <option value="">{{ __('hotel::hotel.for_boarder_optional') }}</option>
        @foreach ($occupantOptions as $occupant)
            <option value="{{ $occupant->boarder_id }}">{{ $occupant->boarder?->name }}</option>
        @endforeach
    </select>
</div>
