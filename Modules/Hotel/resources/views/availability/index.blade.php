<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.availability') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.availability_intro') }}</p>
        </div>

        <form method="GET" action="{{ route('admin.hotel.availability') }}" class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div>
                    <x-input-label for="check_in_date" :value="__('hotel::hotel.check_in')" />
                    <x-text-input id="check_in_date" name="check_in_date" type="date" required :value="$checkIn->format('Y-m-d')" />
                </div>
                <div>
                    <x-input-label for="check_out_date" :value="__('hotel::hotel.check_out')" />
                    <x-text-input id="check_out_date" name="check_out_date" type="date" :value="$checkOut?->format('Y-m-d')" />
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold">{{ __('hotel::hotel.find_free_rooms') }}</button>
            </div>
            <x-input-error :messages="$errors->get('check_out_date')" class="mt-2" />
        </form>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 text-sm font-semibold text-slate-700">
                {{ $checkIn->format('d M Y') }} → {{ $checkOut?->format('d M Y') ?? __('hotel::hotel.open_stay') }}
                · {{ trans_choice('hotel::hotel.free_rooms_count', $freeRooms->count(), ['count' => $freeRooms->count()]) }}
            </div>
            <table class="min-w-full text-left text-sm divide-y divide-slate-100">
                <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                    <tr>
                        <th class="py-3 pl-6 pr-3">{{ __('hotel::hotel.room') }}</th>
                        <th class="px-3 py-3">{{ __('hotel::hotel.room_type') }}</th>
                        <th class="px-3 py-3">{{ __('hotel::hotel.capacity') }}</th>
                        <th class="px-3 py-3">{{ __('hotel::hotel.daily_rate') }}</th>
                        <th class="py-3 pl-3 pr-6"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($freeRooms as $room)
                        <tr>
                            <td class="py-3 pl-6 pr-3 font-bold text-slate-900">{{ $room->room_number }} <span class="text-2xs font-normal text-slate-400">{{ $room->block }} {{ $room->floor }}</span></td>
                            <td class="px-3 py-3 text-xs text-slate-700">{{ $room->roomType?->name }}</td>
                            <td class="px-3 py-3 text-xs text-slate-700">{{ $room->capacity }} {{ __('hotel::hotel.guests') }}</td>
                            <td class="px-3 py-3 text-xs font-semibold text-slate-800">{{ $currency }}{{ number_format((float) $room->effectiveDailyRate(), 2) }}</td>
                            <td class="py-3 pl-3 pr-6 text-right">
                                @can('bookings.create')
                                    <a href="{{ route('admin.hotel.bookings.create', ['check_in_date' => $checkIn->format('Y-m-d'), 'check_out_date' => $checkOut?->format('Y-m-d'), 'room_ids' => [$room->id]]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-brand-600 text-white text-2xs font-bold">{{ __('hotel::hotel.book') }}</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-sm text-slate-500">{{ __('hotel::hotel.no_free_rooms') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
