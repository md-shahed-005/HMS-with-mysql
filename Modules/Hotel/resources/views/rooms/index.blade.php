@php
    $filterClass = 'w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.rooms'),
            'intro' => __('hotel::hotel.rooms_intro'),
            'count' => $rooms->total(),
            'createUrl' => route('admin.hotel.rooms.create'),
            'createPermission' => 'rooms.manage',
        ])

        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.hotel.rooms.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search') }}" class="{{ $filterClass }} flex-1 px-4">

                <select name="room_type" class="{{ $filterClass }} lg:w-48 pl-3.5 pr-8">
                    <option value="">{{ __('hotel::hotel.all_room_types') }}</option>
                    @foreach ($roomTypes as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('room_type') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>

                <select name="status" class="{{ $filterClass }} lg:w-44 pl-3.5 pr-8">
                    <option value="">{{ __('admin.any_status') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 lg:flex-none px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        {{ __('admin.filter') }}
                    </button>
                    @if (request()->hasAny(['q', 'room_type', 'status']))
                        <a href="{{ route('admin.hotel.rooms.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xs font-medium transition-colors">
                            {{ __('admin.clear_filters') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th scope="col" class="py-3.5 pl-6 pr-3">{{ __('hotel::hotel.room') }}</th>
                            @if ($showClientColumn)
                                <th scope="col" class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.room_type') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.block') }} / {{ __('hotel::hotel.floor') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.capacity') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.daily_rate') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($rooms as $room)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3">
                                    <a href="{{ route('admin.hotel.rooms.show', $room) }}" class="flex items-center gap-3 group">
                                        @if ($cover = $room->images->first())
                                            <img src="{{ $cover->url }}" alt="" class="h-10 w-14 shrink-0 rounded-lg object-cover ring-1 ring-slate-200">
                                        @else
                                            <span class="h-10 w-14 shrink-0 rounded-lg bg-slate-100"></span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm group-hover:text-brand-700">{{ $room->room_number }}</div>
                                            @if ($room->features)
                                                <div class="flex flex-wrap gap-1 mt-1">
                                                    @foreach ($room->features as $feature)
                                                        <span class="inline-flex px-1.5 py-0.5 rounded text-3xs font-semibold bg-slate-100 text-slate-600">{{ __('hotel::hotel.feature.'.$feature) }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </a>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $room->client?->name ?? '—' }}</td>
                                @endif
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-700">{{ $room->roomType?->name ?? '—' }}</td>
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600">{{ $room->block ?? '—' }} / {{ $room->floor ?? '—' }}</td>
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600">{{ $room->capacity }} {{ __('hotel::hotel.guests') }}</td>
                                <td class="px-3 py-4 text-xs sm:text-sm">
                                    <span class="font-semibold text-slate-800">{{ $currency }}{{ number_format((float) $room->effectiveDailyRate(), 2) }}</span>
                                    @if ($room->daily_rate === null)
                                        <div class="text-3xs text-slate-400">{{ __('hotel::hotel.uses_type_rate') }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $room->status->badgeClasses() }}">
                                        {{ $room->status->label() }}
                                    </span>
                                </td>
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    @include('hotel::partials.row-actions', [
                                        'permission' => 'rooms.manage',
                                        'editUrl' => route('admin.hotel.rooms.edit', $room),
                                        'deleteUrl' => route('admin.hotel.rooms.destroy', $room),
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showClientColumn ? 8 : 7 }}" class="py-12 text-center text-sm font-semibold text-slate-700">
                                    {{ __('admin.no_records_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($rooms->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $rooms->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
