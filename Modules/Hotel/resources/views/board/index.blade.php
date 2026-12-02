@php
    $stateClasses = [
        'free' => 'border-emerald-200 bg-emerald-50 hover:border-emerald-400',
        'reserved' => 'border-sky-200 bg-sky-50 hover:border-sky-400',
        'occupied' => 'border-rose-200 bg-rose-50 hover:border-rose-400',
        'maintenance' => 'border-amber-200 bg-amber-50',
        'inactive' => 'border-slate-200 bg-slate-100 opacity-70',
    ];
    $dotClasses = ['free' => 'bg-emerald-500', 'reserved' => 'bg-sky-500', 'occupied' => 'bg-rose-500', 'maintenance' => 'bg-amber-500', 'inactive' => 'bg-slate-400'];
@endphp

<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.room_board') }}</h1>
                <p class="text-xs text-slate-500 mt-0.5">{{ $date->format('l, d M Y') }} @if ($date->equalTo($today)) · {{ __('hotel::hotel.today') }} @endif</p>
            </div>

            <form method="GET" action="{{ route('admin.hotel.board') }}" class="flex items-center gap-2">
                <a href="{{ route('admin.hotel.board', ['date' => $date->subDay()->format('Y-m-d')]) }}" class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">‹</a>
                <input type="date" name="date" value="{{ $date->format('Y-m-d') }}" onchange="this.form.submit()" class="rounded-lg border-slate-300 py-1.5 text-sm">
                <a href="{{ route('admin.hotel.board', ['date' => $date->addDay()->format('Y-m-d')]) }}" class="p-2 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50">›</a>
                @unless ($date->equalTo($today))
                    <a href="{{ route('admin.hotel.board') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700">{{ __('hotel::hotel.today') }}</a>
                @endunless
            </form>
        </div>

        {{-- LEGEND --}}
        <div class="flex flex-wrap gap-3">
            @foreach (\Modules\Hotel\Http\Controllers\RoomBoardController::STATES as $state)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                    <span class="h-2 w-2 rounded-full {{ $dotClasses[$state] }}"></span>
                    {{ __('hotel::hotel.board_state.'.$state) }} <span class="text-slate-400">{{ $counts[$state] ?? 0 }}</span>
                </span>
            @endforeach
        </div>

        @forelse ($groups as $groupName => $tiles)
            <div class="space-y-2">
                @if ($groupName !== '')
                    <h2 class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ $groupName }}</h2>
                @endif
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-3">
                    @foreach ($tiles as $tile)
                        @php
                            $room = $tile['room'];
                            $span = $tile['span'];
                            $url = match (true) {
                                $span !== null => route('admin.hotel.bookings.show', $span->booking_id),
                                $tile['state'] === 'free' && auth()->user()->can('bookings.create') => route('admin.hotel.bookings.create', ['check_in_date' => $date->format('Y-m-d'), 'room_ids' => [$room->id]]),
                                default => route('admin.hotel.rooms.show', $room),
                            };
                        @endphp
                        <a href="{{ $url }}" class="block rounded-xl border p-3 transition-colors {{ $stateClasses[$tile['state']] }}">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-extrabold text-slate-900">{{ $room->room_number }}</span>
                                <span class="h-2 w-2 rounded-full {{ $dotClasses[$tile['state']] }}"></span>
                            </div>
                            <div class="text-3xs text-slate-500 truncate">{{ $room->roomType?->name }}</div>
                            <div class="mt-1 text-2xs font-semibold text-slate-700 truncate">
                                @if ($span)
                                    {{ $span->booking?->primaryBoarder?->name }}
                                    @if ($span->activeOccupants->count() > 1) +{{ $span->activeOccupants->count() - 1 }} @endif
                                @else
                                    {{ __('hotel::hotel.board_state.'.$tile['state']) }}
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <p class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</p>
        @endforelse
    </div>
</x-app-layout>
