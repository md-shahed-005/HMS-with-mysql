@use('Modules\Hotel\Enums\BookingStatus')
@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $isOpen = $booking->status->holdsRooms();
    $activeSpans = $booking->bookingRooms->whereNull('released_at');
@endphp

<x-app-layout>
    <div class="max-w-6xl mx-auto space-y-6">
        {{-- HEADER --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.hotel.bookings.index') }}" class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
                </a>
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $booking->booking_no }}</h1>
                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $booking->status->badgeClasses() }}">{{ $booking->status->label() }}</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $booking->check_in_date->format('d M Y') }} → {{ $booking->check_out_date?->format('d M Y') ?? __('hotel::hotel.open_stay') }}
                        @if ($booking->source) · {{ $booking->source->label() }} @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2" x-data="{ cancelling: false }">
                @if ($isOpen)
                    @can('bookings.update')
                        <a href="{{ route('admin.hotel.bookings.edit', $booking) }}" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('hotel::hotel.edit_dates') }}</a>
                    @endcan
                @endif

                @if ($booking->status === BookingStatus::CheckedIn)
                    @can('bookings.checkout')
                        <a href="{{ route('admin.hotel.bookings.check-out', $booking) }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-700 text-white text-xs font-bold shadow-sm">{{ __('hotel::hotel.check_out_action') }}</a>
                    @endcan
                @endif

                @if ($isOpen)
                    @can('invoices.create')
                        <form method="POST" action="{{ route('admin.hotel.bookings.invoices.store', $booking) }}">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">{{ __('hotel::hotel.interim_bill') }}</button>
                        </form>
                    @endcan
                @endif

                @if ($booking->status === BookingStatus::Reserved)
                    @can('bookings.checkin')
                        <form method="POST" action="{{ route('admin.hotel.bookings.check-in', $booking) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @can('payments.create')
                                <label class="flex items-center gap-1 text-2xs font-semibold text-slate-500">
                                    {{ __('hotel::hotel.deposit') }}
                                    <input type="number" name="deposit" min="0" step="0.01" value="{{ old('deposit', $defaultDeposit + 0) }}" class="w-24 rounded-lg border-slate-300 py-1.5 text-xs">
                                </label>
                                <label class="flex items-center gap-1 text-2xs font-semibold text-slate-500">
                                    {{ __('hotel::hotel.advance') }}
                                    <input type="number" name="advance" min="0" step="0.01" value="{{ old('advance', 0) }}" class="w-24 rounded-lg border-slate-300 py-1.5 text-xs">
                                </label>
                            @endcan
                            @if ($blacklistedOccupants->isNotEmpty())
                                <label class="flex items-center gap-1.5 text-2xs font-semibold text-rose-700">
                                    <input type="checkbox" name="acknowledge_blacklist" value="1" class="rounded border-rose-300 text-rose-600">
                                    {{ __('hotel::hotel.acknowledge_blacklist') }}
                                </label>
                            @endif
                            <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm">{{ __('hotel::hotel.check_in_action') }}</button>
                        </form>
                    @endcan

                    @can('bookings.cancel')
                        <form method="POST" action="{{ route('admin.hotel.bookings.no-show', $booking) }}" onsubmit="return confirm('{{ __('admin.confirm') }}')">
                            @csrf
                            <button type="submit" class="px-3 py-2 rounded-xl border border-amber-200 bg-white text-xs font-semibold text-amber-700 hover:bg-amber-50">{{ __('hotel::hotel.mark_no_show') }}</button>
                        </form>
                        <button type="button" @click="cancelling = ! cancelling" class="px-3 py-2 rounded-xl border border-rose-200 bg-white text-xs font-semibold text-rose-700 hover:bg-rose-50">{{ __('hotel::hotel.cancel_booking') }}</button>
                        <form method="POST" action="{{ route('admin.hotel.bookings.cancel', $booking) }}" x-show="cancelling" x-cloak class="flex w-full items-center gap-2">
                            @csrf
                            <input type="text" name="cancel_reason" required maxlength="255" placeholder="{{ __('hotel::hotel.cancel_reason') }}" class="{{ $inputClass }}">
                            <button type="submit" class="shrink-0 px-3 py-2 rounded-xl bg-rose-600 text-white text-xs font-bold">{{ __('hotel::hotel.confirm_cancel') }}</button>
                        </form>
                    @endcan
                @endif
            </div>
        </div>

        @if ($booking->status === BookingStatus::Cancelled && $booking->cancel_reason)
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ __('hotel::hotel.cancel_reason') }}: {{ $booking->cancel_reason }}</div>
        @endif

        @if ($isOpen && $blacklistedOccupants->isNotEmpty())
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <span class="font-bold">{{ __('hotel::hotel.blacklisted') }}:</span>
                {{ $blacklistedOccupants->map(fn ($occupant) => $occupant->boarder->name.' ('.$occupant->boarder->blacklist_reason.')')->implode(', ') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- ROOMS & OCCUPANTS --}}
            <div class="lg:col-span-2 space-y-4">
                @foreach ($booking->bookingRooms as $span)
                    <div class="rounded-2xl bg-white border p-5 shadow-xs space-y-4 {{ $span->isReleased() ? 'border-slate-200 opacity-70' : 'border-slate-200/80' }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.hotel.rooms.show', $span->room_id) }}" class="text-lg font-extrabold text-slate-900 hover:text-brand-700">{{ __('hotel::hotel.room') }} {{ $span->room?->room_number }}</a>
                                    <span class="text-xs text-slate-500">{{ $span->room?->roomType?->name }} · {{ $span->room?->capacity }} {{ __('hotel::hotel.guests') }}</span>
                                    @if ($span->isReleased())
                                        <span class="px-2 py-0.5 rounded text-3xs font-bold uppercase bg-slate-100 text-slate-500">{{ __('hotel::hotel.moved_out') }}</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ $span->start_date->format('d M') }} → {{ $span->end_date?->format('d M Y') ?? __('hotel::hotel.open_stay') }}
                                    · {{ trans_choice('hotel::hotel.days_count', $stay->billedDays($span, $today), ['count' => $stay->billedDays($span, $today)]) }}
                                    @if ($span->billed_days_override !== null) <span class="text-amber-600">({{ __('hotel::hotel.overridden') }})</span> @endif
                                    × {{ $currency }}{{ number_format((float) $span->daily_rate, 2) }}
                                    = <span class="font-bold text-slate-800">{{ $currency }}{{ number_format((float) $stay->rent($span, $today), 2) }}</span>
                                </p>
                            </div>

                            @if ($isOpen && ! $span->isReleased())
                                <div class="flex flex-wrap items-center gap-2">
                                    @can('bookings.update')
                                        <form method="POST" action="{{ route('admin.hotel.bookings.rooms.transfer', [$booking, $span]) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            <select name="room_id" required class="rounded-lg border-slate-300 py-1.5 text-xs">
                                                <option value="">{{ __('hotel::hotel.move_to') }}</option>
                                                @foreach ($transferRooms as $freeRoom)
                                                    <option value="{{ $freeRoom->id }}">{{ $freeRoom->room_number }} · {{ $freeRoom->roomType?->name }} · {{ $currency }}{{ number_format((float) $freeRoom->effectiveDailyRate(), 0) }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-white text-2xs font-semibold">{{ __('hotel::hotel.transfer') }}</button>
                                        </form>

                                        @if ($booking->status === BookingStatus::Reserved && $activeSpans->count() > 1)
                                            <form method="POST" action="{{ route('admin.hotel.bookings.rooms.destroy', [$booking, $span]) }}" onsubmit="return confirm('{{ __('admin.confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-700 text-2xs font-semibold hover:bg-rose-50">{{ __('hotel::hotel.remove_room') }}</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            @endif
                        </div>

                        {{-- occupants --}}
                        <ul class="divide-y divide-slate-100 rounded-xl border border-slate-100">
                            @forelse ($span->occupants as $occupant)
                                <li class="flex items-center justify-between gap-3 px-3 py-2 text-sm">
                                    <div>
                                        <a href="{{ route('admin.hotel.boarders.show', $occupant->boarder_id) }}" class="font-semibold text-slate-900 hover:text-brand-700">{{ $occupant->boarder?->name }}</a>
                                        <span class="text-xs text-slate-500">{{ $occupant->boarder?->phone }}</span>
                                        @if ($occupant->is_primary)
                                            <span class="ml-1 px-1.5 py-0.5 rounded text-3xs font-bold uppercase bg-brand-50 text-brand-700">{{ __('hotel::hotel.payer') }}</span>
                                        @endif
                                        @if ($occupant->boarder?->is_blacklisted)
                                            <span class="ml-1 px-1.5 py-0.5 rounded text-3xs font-bold uppercase bg-rose-50 text-rose-700">{{ __('hotel::hotel.blacklisted') }}</span>
                                        @endif
                                        @if ($occupant->end_date)
                                            <span class="ml-1 text-2xs text-slate-400">{{ __('hotel::hotel.left_on', ['date' => $occupant->end_date->format('d M')]) }}</span>
                                        @endif
                                    </div>
                                    @if ($isOpen && ! $occupant->end_date)
                                        @can('bookings.update')
                                            <form method="POST" action="{{ route('admin.hotel.bookings.occupants.destroy', [$booking, $occupant]) }}" onsubmit="return confirm('{{ __('admin.confirm') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-2xs font-semibold text-rose-600 hover:underline">{{ __('hotel::hotel.remove') }}</button>
                                            </form>
                                        @endcan
                                    @endif
                                </li>
                            @empty
                                <li class="px-3 py-2 text-xs text-slate-400">{{ __('hotel::hotel.no_occupants') }}</li>
                            @endforelse
                        </ul>

                        {{-- rent override --}}
                        @if ($isOpen)
                            @can('bookings.override_rent')
                                <details class="text-xs">
                                    <summary class="cursor-pointer font-semibold text-slate-500 hover:text-slate-800">{{ __('hotel::hotel.change_rent') }}</summary>
                                    <form method="POST" action="{{ route('admin.hotel.bookings.rooms.rate', [$booking, $span]) }}" class="mt-2 flex flex-wrap items-end gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="space-y-1">
                                            <span class="block text-2xs font-semibold text-slate-500">{{ __('hotel::hotel.daily_rate') }}</span>
                                            <input type="number" name="daily_rate" min="0" step="0.01" required value="{{ $span->daily_rate }}" class="w-32 rounded-lg border-slate-300 py-1.5 text-xs">
                                        </label>
                                        <label class="space-y-1">
                                            <span class="block text-2xs font-semibold text-slate-500">{{ __('hotel::hotel.billed_days') }}</span>
                                            <input type="number" name="billed_days_override" min="0" value="{{ $span->billed_days_override }}" placeholder="{{ __('hotel::hotel.auto') }}" class="w-24 rounded-lg border-slate-300 py-1.5 text-xs">
                                        </label>
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-white text-2xs font-semibold">{{ __('admin.save') }}</button>
                                    </form>
                                </details>
                            @endcan
                        @endif
                    </div>
                @endforeach

                @include('hotel::bookings.partials.charges')

                @include('hotel::bookings.partials.payments')

                {{-- ADD OCCUPANT / ADD ROOM --}}
                @if ($isOpen)
                    @can('bookings.update')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <form method="POST" action="{{ route('admin.hotel.bookings.occupants.store', $booking) }}" class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
                                @csrf
                                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.add_occupant') }}</h3>
                                <select name="booking_room_id" required class="{{ $inputClass }}">
                                    @foreach ($activeSpans as $span)
                                        <option value="{{ $span->id }}">{{ __('hotel::hotel.room') }} {{ $span->room?->room_number }} ({{ $span->occupants->whereNull('end_date')->count() }}/{{ $span->room?->capacity }})</option>
                                    @endforeach
                                </select>
                                @include('hotel::partials.boarder-picker', ['pickerId' => 'occupant-boarder', 'label' => __('hotel::hotel.boarder')])
                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('hotel::hotel.add_occupant') }}</button>
                            </form>

                            <form method="POST" action="{{ route('admin.hotel.bookings.rooms.store', $booking) }}" class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
                                @csrf
                                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.add_room') }}</h3>
                                <select name="room_id" required class="{{ $inputClass }}">
                                    <option value=""></option>
                                    @foreach ($transferRooms as $freeRoom)
                                        <option value="{{ $freeRoom->id }}">{{ $freeRoom->room_number }} · {{ $freeRoom->roomType?->name }} · {{ $currency }}{{ number_format((float) $freeRoom->effectiveDailyRate(), 0) }}</option>
                                    @endforeach
                                </select>
                                <div>
                                    <x-input-label for="add_room_start" :value="__('hotel::hotel.from_date')" />
                                    <x-text-input id="add_room_start" name="start_date" type="date" required
                                                  :value="($booking->status === BookingStatus::CheckedIn ? $today->max($booking->check_in_date) : $booking->check_in_date)->format('Y-m-d')" />
                                </div>
                                <x-input-error :messages="array_merge($errors->get('room_id'), $errors->get('start_date'))" />
                                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('hotel::hotel.add_room') }}</button>
                            </form>
                        </div>
                    @endcan
                @endif
            </div>

            {{-- SIDE: SUMMARY --}}
            <div class="space-y-4">
                <div class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.paying_boarder') }}</h3>
                    <a href="{{ route('admin.hotel.boarders.show', $booking->primary_boarder_id) }}" class="flex items-center gap-3 group">
                        <img src="{{ $booking->primaryBoarder?->photo_url }}" alt="" class="h-10 w-10 rounded-full object-cover">
                        <div>
                            <div class="font-bold text-slate-900 group-hover:text-brand-700">{{ $booking->primaryBoarder?->name }}</div>
                            <div class="text-xs text-slate-500">{{ $booking->primaryBoarder?->phone }} · {{ $booking->primaryBoarder?->code }}</div>
                        </div>
                    </a>
                </div>

                @include('hotel::bookings.partials.folio')

                <dl class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs space-y-2 text-xs">
                    @if ($booking->checked_in_at)
                        <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.checked_in_at') }}</dt><dd class="font-semibold">{{ $booking->checked_in_at->format('d M Y H:i') }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('hotel::hotel.created_by') }}</dt><dd class="font-semibold">{{ $booking->creator?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">{{ __('admin.created_at') }}</dt><dd class="font-semibold">{{ $booking->created_at->format('d M Y H:i') }}</dd></div>
                    @if ($booking->notes)
                        <div class="pt-2 border-t border-slate-100 text-slate-700 whitespace-pre-line">{{ $booking->notes }}</div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</x-app-layout>
