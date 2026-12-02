@php
    $filterClass = 'w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.boarders'),
            'intro' => __('hotel::hotel.boarders_intro'),
            'count' => $boarders->total(),
            'createUrl' => route('admin.hotel.boarders.create'),
            'createPermission' => 'boarders.create',
        ])

        <a href="{{ route('admin.hotel.boarders.export') }}" class="inline-flex text-xs font-semibold text-emerald-700 hover:underline">{{ __('admin.export_excel') }}</a>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.hotel.boarders.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('hotel::hotel.boarder_search_placeholder') }}" class="{{ $filterClass }} flex-1 px-4">

                <select name="status" class="{{ $filterClass }} lg:w-48 pl-3.5 pr-8">
                    <option value="">{{ __('admin.any_status') }}</option>
                    <option value="clear" @selected(request('status') === 'clear')>{{ __('hotel::hotel.not_blacklisted') }}</option>
                    <option value="blacklisted" @selected(request('status') === 'blacklisted')>{{ __('hotel::hotel.blacklisted') }}</option>
                </select>

                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 lg:flex-none px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold shadow-xs transition-colors">
                        {{ __('admin.filter') }}
                    </button>
                    @if (request()->hasAny(['q', 'status']))
                        <a href="{{ route('admin.hotel.boarders.index') }}" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-100 text-xs font-medium transition-colors">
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
                            <th scope="col" class="py-3.5 pl-6 pr-3">{{ __('hotel::hotel.boarder') }}</th>
                            @if ($showClientColumn)
                                <th scope="col" class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.phone') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('hotel::hotel.id_document') }}</th>
                            <th scope="col" class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th scope="col" class="py-3.5 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($boarders as $boarder)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="py-4 pl-6 pr-3">
                                    <a href="{{ route('admin.hotel.boarders.show', $boarder) }}" class="flex items-center gap-3 group">
                                        <img src="{{ $boarder->photo_url }}" alt="" class="h-10 w-10 rounded-full object-cover ring-2 ring-slate-100 shrink-0">
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-900 text-xs sm:text-sm truncate group-hover:text-brand-700">{{ $boarder->name }}</div>
                                            <div class="text-2xs text-slate-400 mt-0.5">{{ $boarder->code }}</div>
                                        </div>
                                    </a>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-4 text-xs font-semibold text-slate-700">{{ $boarder->client?->name ?? '—' }}</td>
                                @endif
                                <td class="px-3 py-4 text-xs sm:text-sm text-slate-700">{{ $boarder->phone }}</td>
                                <td class="px-3 py-4 text-xs text-slate-600">
                                    @if ($boarder->id_type)
                                        <span class="font-semibold">{{ $boarder->id_type->label() }}</span> {{ $boarder->id_number }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-3 py-4">
                                    @if ($boarder->is_blacklisted)
                                        <span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-semibold border bg-rose-50 text-rose-700 border-rose-200" title="{{ $boarder->blacklist_reason }}">
                                            {{ __('hotel::hotel.blacklisted') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 pl-3 pr-6 text-right whitespace-nowrap">
                                    @include('hotel::partials.row-actions', [
                                        'permission' => 'boarders.update',
                                        'editUrl' => route('admin.hotel.boarders.edit', $boarder),
                                        'deleteUrl' => auth()->user()->can('boarders.delete') ? route('admin.hotel.boarders.destroy', $boarder) : null,
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $showClientColumn ? 6 : 5 }}" class="py-12 text-center text-sm font-semibold text-slate-700">
                                    {{ __('admin.no_records_found') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($boarders->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $boarders->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
