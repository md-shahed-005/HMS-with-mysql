@php
    $filterClass = 'w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.room_types'),
            'intro' => __('hotel::hotel.room_types_intro'),
            'count' => $roomTypes->total(),
            'createUrl' => route('admin.hotel.room-types.create'),
            'createPermission' => 'rooms.manage',
        ])

        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.hotel.room-types.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search') }}" class="{{ $filterClass }} flex-1 px-4">

                <select name="status" class="{{ $filterClass }} lg:w-44 pl-3.5 pr-8">
                    <option value="">{{ __('admin.any_status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.inactive') }}</option>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 lg:flex-none px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        {{ __('admin.filter') }}
                    </button>
                    @if (request()->hasAny(['q', 'status']))
                        <a href="{{ route('admin.hotel.room-types.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xs font-medium transition-colors">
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
                            <th scope="col" class="py-3.5 pl-6 pr-3">{{ __('admin.name') }}</th>
                            @if ($showClientColumn)
                                <th scope="col" class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.default_capacity') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.default_daily_rate') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.rooms_count') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($roomTypes as $roomType)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3">
                                    <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $roomType->name }}</div>
                                    @if ($roomType->description)
                                        <div class="text-2xs text-slate-400 mt-0.5 truncate max-w-xs">{{ $roomType->description }}</div>
                                    @endif
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $roomType->client?->name ?? '—' }}</td>
                                @endif
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600">{{ $roomType->default_capacity }} {{ __('hotel::hotel.guests') }}</td>
                                <td class="px-3 py-4 text-xs sm:text-sm font-semibold text-slate-800">{{ $currency }}{{ number_format((float) $roomType->default_daily_rate, 2) }}</td>
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-600">{{ $roomType->rooms_count }}</td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $roomType->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                        {{ $roomType->is_active ? __('admin.active') : __('admin.inactive') }}
                                    </span>
                                </td>
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    @include('hotel::partials.row-actions', [
                                        'permission' => 'rooms.manage',
                                        'editUrl' => route('admin.hotel.room-types.edit', $roomType),
                                        'deleteUrl' => route('admin.hotel.room-types.destroy', $roomType),
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showClientColumn ? 7 : 6 }}" class="py-12 text-center text-sm font-semibold text-slate-700">
                                    {{ __('admin.no_records_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($roomTypes->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $roomTypes->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
