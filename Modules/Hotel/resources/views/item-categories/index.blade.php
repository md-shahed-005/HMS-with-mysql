<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        @include('hotel::partials.page-header', [
            'title' => __('hotel::hotel.item_categories'),
            'intro' => __('hotel::hotel.item_categories_intro'),
            'count' => $categories->count(),
            'createUrl' => route('admin.hotel.item-categories.create'),
            'createPermission' => 'inventory.manage',
        ])

        <a href="{{ route('admin.hotel.items.index') }}" class="inline-flex text-xs font-semibold text-brand-700 hover:underline">← {{ __('hotel::hotel.inventory') }}</a>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                    <tr>
                        <th class="py-3.5 pl-6 pr-3">{{ __('admin.name') }}</th>
                        @if ($showClientColumn)
                            <th class="px-3 py-3.5">{{ __('admin.client') }}</th>
                        @endif
                        <th class="px-3 py-3.5">{{ __('hotel::hotel.items_count') }}</th>
                        <th class="px-3 py-3.5">{{ __('hotel::hotel.sort_order') }}</th>
                        <th class="py-3.5 pl-3 pr-6"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 pl-6 pr-3 font-bold text-slate-900">
                                <a href="{{ route('admin.hotel.items.index', ['category' => $category->id]) }}" class="hover:text-brand-700">{{ $category->name }}</a>
                            </td>
                            @if ($showClientColumn)
                                <td class="px-3 py-3.5 text-xs font-semibold text-slate-700">{{ $category->client?->name }}</td>
                            @endif
                            <td class="px-3 py-3.5 text-slate-600">{{ $category->items_count }}</td>
                            <td class="px-3 py-3.5 text-slate-600">{{ $category->sort_order }}</td>
                            <td class="py-3.5 pl-3 pr-6 text-right">
                                @include('hotel::partials.row-actions', [
                                    'permission' => 'inventory.manage',
                                    'editUrl' => route('admin.hotel.item-categories.edit', $category),
                                    'deleteUrl' => route('admin.hotel.item-categories.destroy', $category),
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $showClientColumn ? 5 : 4 }}" class="py-12 text-center text-sm font-semibold text-slate-700">{{ __('admin.no_records_found') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
