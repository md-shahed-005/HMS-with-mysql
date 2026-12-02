@php
    $filterClass = 'w-full rounded-xl border-slate-300 bg-slate-50/50 py-2 text-xs sm:text-sm text-slate-700 focus:bg-white focus:border-brand-600 focus:ring-4 focus:ring-brand-600/10 transition-colors';
@endphp

<x-app-layout>
    <div class="space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.inventory'),
            'intro' => __('hotel::hotel.inventory_intro'),
            'count' => $items->total(),
            'createUrl' => route('admin.hotel.items.create'),
            'createPermission' => 'inventory.manage',
        ])

        <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
            <a href="{{ route('admin.hotel.item-categories.index') }}" class="text-brand-700 hover:underline">{{ __('hotel::hotel.item_categories') }}</a>
            <a href="{{ route('admin.hotel.stock.index') }}" class="text-brand-700 hover:underline">{{ __('hotel::hotel.stock_ledger') }}</a>
            @if ($lowStockCount > 0)
                <a href="{{ route('admin.hotel.items.index', ['stock' => 'low']) }}" class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-amber-700">
                    {{ trans_choice('hotel::hotel.low_stock_count', $lowStockCount, ['count' => $lowStockCount]) }}
                </a>
            @endif
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-4 shadow-xs">
            <form method="GET" action="{{ route('admin.hotel.items.index') }}" class="flex flex-col lg:flex-row items-stretch lg:items-center gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('admin.search') }}" class="{{ $filterClass }} flex-1 px-4">
                <select name="category" class="{{ $filterClass }} lg:w-48 pl-3.5 pr-8">
                    <option value="">{{ __('hotel::hotel.all_categories') }}</option>
                    @foreach ($categories as $id => $name)
                        <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
                    @endforeach
                </select>
                <select name="stock" class="{{ $filterClass }} lg:w-40 pl-3.5 pr-8">
                    <option value="">{{ __('hotel::hotel.any_stock') }}</option>
                    <option value="low" @selected(request('stock') === 'low')>{{ __('hotel::hotel.low_stock') }}</option>
                </select>
                <select name="status" class="{{ $filterClass }} lg:w-36 pl-3.5 pr-8">
                    <option value="">{{ __('admin.any_status') }}</option>
                    <option value="active" @selected(request('status') === 'active')>{{ __('admin.active') }}</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>{{ __('admin.inactive') }}</option>
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th class="py-3.5 pl-6 pr-3">{{ __('hotel::hotel.item') }}</th>
                            @if ($showClientColumn)
                                <th class="px-3 py-3.5">{{ __('admin.client') }}</th>
                            @endif
                            <th class="px-3 py-3.5">{{ __('hotel::hotel.category') }}</th>
                            <th class="px-3 py-3.5 text-right">{{ __('hotel::hotel.price') }}</th>
                            <th class="px-3 py-3.5 text-right">{{ __('hotel::hotel.stock') }}</th>
                            <th class="px-3 py-3.5">{{ __('admin.status') }}</th>
                            <th class="py-3.5 pl-3 pr-6"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3.5 pl-6 pr-3">
                                    <div class="font-bold text-slate-900">{{ $item->name }}</div>
                                    <div class="flex gap-1 mt-0.5">
                                        @if ($item->is_returnable)
                                            <span class="px-1.5 py-0.5 rounded text-3xs font-semibold bg-sky-50 text-sky-700">{{ __('hotel::hotel.returnable') }}</span>
                                        @endif
                                        @unless ($item->track_stock)
                                            <span class="px-1.5 py-0.5 rounded text-3xs font-semibold bg-slate-100 text-slate-500">{{ __('hotel::hotel.price_only') }}</span>
                                        @endunless
                                    </div>
                                </td>
                                @if ($showClientColumn)
                                    <td class="px-3 py-3.5 text-xs font-semibold text-slate-700">{{ $item->client?->name }}</td>
                                @endif
                                <td class="px-3 py-3.5 text-xs text-slate-600">{{ $item->category?->name }}</td>
                                <td class="px-3 py-3.5 text-right text-xs font-semibold text-slate-800">{{ $currency }}{{ number_format((float) $item->price, 2) }} <span class="font-normal text-slate-400">/ {{ $item->unit }}</span></td>
                                <td class="px-3 py-3.5 text-right text-xs">
                                    @if ($item->track_stock)
                                        <a href="{{ route('admin.hotel.stock.index', ['item' => $item->id]) }}" class="font-semibold {{ $item->isLowOnStock() ? 'text-amber-700' : 'text-slate-800' }} hover:underline">{{ $item->stock_qty + 0 }}</a>
                                        @if ($item->isLowOnStock())
                                            <div class="text-3xs font-bold uppercase text-amber-600">{{ __('hotel::hotel.low_stock') }}</div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $item->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                        {{ $item->is_active ? __('admin.active') : __('admin.inactive') }}
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-6 text-right">
                                    @include('hotel::partials.row-actions', [
                                        'permission' => 'inventory.manage',
                                        'editUrl' => route('admin.hotel.items.edit', $item),
                                        'deleteUrl' => route('admin.hotel.items.destroy', $item),
                                    ])
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showClientColumn ? 7 : 6 }}" class="py-12 text-center text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $items->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
