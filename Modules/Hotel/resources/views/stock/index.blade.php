@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ __('hotel::hotel.stock_ledger') }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.stock_intro') }}</p>
        </div>

        @if ($canRecord)
            @can('inventory.stock')
                <form method="POST" action="{{ route('admin.hotel.stock.store') }}" class="rounded-2xl bg-white border border-slate-200/80 p-5 shadow-xs grid grid-cols-2 md:grid-cols-6 gap-3 items-end"
                      x-data="{ type: @js(old('type', 'purchase')) }">
                    @csrf
                    <div class="col-span-2">
                        <x-input-label for="stock_item" :value="__('hotel::hotel.item')" />
                        <select id="stock_item" name="item_id" required class="{{ $inputClass }}">
                            <option value=""></option>
                            @foreach ($trackedItems as $trackedItem)
                                <option value="{{ $trackedItem->id }}" @selected((string) old('item_id', request('item')) === (string) $trackedItem->id)>{{ $trackedItem->name }} ({{ $trackedItem->stock_qty + 0 }} {{ $trackedItem->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="stock_type" :value="__('hotel::hotel.type')" />
                        <select id="stock_type" name="type" x-model="type" class="{{ $inputClass }}">
                            @foreach ($manualTypes as $manualType)
                                <option value="{{ $manualType->value }}">{{ $manualType->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="stock_qty" :value="__('hotel::hotel.qty')" />
                        <input id="stock_qty" type="number" name="quantity" step="0.01" required value="{{ old('quantity') }}" class="{{ $inputClass }}">
                        <p x-show="type === 'adjustment'" x-cloak class="text-3xs text-slate-400 mt-0.5">{{ __('hotel::hotel.adjustment_help') }}</p>
                    </div>
                    <div x-show="type === 'purchase'">
                        <x-input-label for="stock_cost" :value="__('hotel::hotel.unit_cost')" />
                        <input id="stock_cost" type="number" name="unit_cost" min="0" step="0.01" value="{{ old('unit_cost') }}" class="{{ $inputClass }}">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('admin.save') }}</button>
                    </div>
                    <div class="col-span-2 md:col-span-6">
                        <input type="text" name="note" maxlength="255" value="{{ old('note') }}" placeholder="{{ __('hotel::hotel.note_optional') }}" class="{{ $inputClass }}">
                    </div>
                    <div class="col-span-2 md:col-span-6">
                        <x-input-error :messages="array_merge($errors->get('item_id'), $errors->get('type'), $errors->get('quantity'), $errors->get('unit_cost'))" />
                    </div>
                </form>
            @endcan
        @endif

        <form method="GET" action="{{ route('admin.hotel.stock.index') }}" class="flex flex-wrap items-center gap-2">
            <select name="item" class="rounded-lg border-slate-300 py-1.5 text-xs">
                <option value="">{{ __('hotel::hotel.all_items') }}</option>
                @foreach ($trackedItems as $trackedItem)
                    <option value="{{ $trackedItem->id }}" @selected((string) request('item') === (string) $trackedItem->id)>{{ $trackedItem->name }}</option>
                @endforeach
            </select>
            <select name="type" class="rounded-lg border-slate-300 py-1.5 text-xs">
                <option value="">{{ __('hotel::hotel.all_types') }}</option>
                @foreach ($types as $movementType)
                    <option value="{{ $movementType->value }}" @selected(request('type') === $movementType->value)>{{ $movementType->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">{{ __('admin.filter') }}</button>
        </form>

        <div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm divide-y divide-slate-200/80">
                    <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                        <tr>
                            <th class="py-3 pl-6 pr-3">{{ __('hotel::hotel.when') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.item') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.type') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('hotel::hotel.qty') }}</th>
                            <th class="px-3 py-3 text-right">{{ __('hotel::hotel.balance') }}</th>
                            <th class="px-3 py-3">{{ __('hotel::hotel.reference') }}</th>
                            <th class="py-3 pl-3 pr-6">{{ __('hotel::hotel.by') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($movements as $movement)
                            <tr>
                                <td class="py-2.5 pl-6 pr-3 text-xs text-slate-500 whitespace-nowrap">{{ $movement->created_at->format('d M Y H:i') }}</td>
                                <td class="px-3 py-2.5 text-xs font-semibold text-slate-900">{{ $movement->item?->name }}</td>
                                <td class="px-3 py-2.5 text-xs text-slate-600">{{ $movement->type->label() }}</td>
                                <td class="px-3 py-2.5 text-right text-xs font-bold {{ (float) $movement->quantity < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ (float) $movement->quantity > 0 ? '+' : '' }}{{ $movement->quantity + 0 }}</td>
                                <td class="px-3 py-2.5 text-right text-xs text-slate-700">{{ $movement->balance_after + 0 }}</td>
                                <td class="px-3 py-2.5 text-xs text-slate-600">
                                    @if ($movement->charge?->booking)
                                        <a href="{{ route('admin.hotel.bookings.show', $movement->charge->booking_id) }}" class="text-brand-700 hover:underline">{{ $movement->charge->booking->booking_no }}</a>
                                    @else
                                        {{ $movement->note }}
                                    @endif
                                    @if ($movement->unit_cost !== null) · @ {{ number_format((float) $movement->unit_cost, 2) }} @endif
                                </td>
                                <td class="py-2.5 pl-3 pr-6 text-xs text-slate-500">{{ $movement->creator?->name ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-10 text-center text-sm text-slate-500">{{ __('admin.no_records_found') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($movements->hasPages())
                <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">{{ $movements->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
