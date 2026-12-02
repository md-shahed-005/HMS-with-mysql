@php
    $selectClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
@endphp

<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.items.index'),
            'title' => ($item->exists ? __('admin.edit') : __('admin.new')).' '.__('hotel::hotel.item'),
            'intro' => __('hotel::hotel.item_form_intro'),
        ])

        <form method="POST" action="{{ $item->exists ? route('admin.hotel.items.update', $item) : route('admin.hotel.items.store') }}"
              x-data="{ tracked: @js((bool) old('track_stock', $item->track_stock)), returnable: @js((bool) old('is_returnable', $item->is_returnable)) }"
              class="space-y-6">
            @csrf
            @if ($item->exists)
                @method('PUT')
            @endif

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="name" :value="__('admin.name')" />
                        <x-text-input id="name" name="name" type="text" required maxlength="150" :value="old('name', $item->name)" placeholder="Biryani" />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-input-label for="item_category_id" :value="__('hotel::hotel.category')" />
                        <select id="item_category_id" name="item_category_id" required class="{{ $selectClass }}">
                            <option value=""></option>
                            @foreach ($categories as $id => $name)
                                <option value="{{ $id }}" @selected((string) old('item_category_id', $item->item_category_id) === (string) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('item_category_id')" />
                    </div>
                    <div>
                        <x-input-label for="price" :value="__('hotel::hotel.price')" />
                        <x-text-input id="price" name="price" type="number" min="0" step="0.01" required :value="old('price', $item->price)" />
                        <x-input-error :messages="$errors->get('price')" />
                    </div>
                    <div>
                        <x-input-label for="unit" :value="__('hotel::hotel.unit')" />
                        <x-text-input id="unit" name="unit" type="text" required maxlength="20" list="unit-suggestions" :value="old('unit', $item->unit)" />
                        <datalist id="unit-suggestions">
                            @foreach (['piece', 'plate', 'glass', 'hour', 'kg', 'set', 'day'] as $unit)
                                <option value="{{ $unit }}">
                            @endforeach
                        </datalist>
                        <x-input-error :messages="$errors->get('unit')" />
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="block text-sm font-bold text-slate-800">{{ __('hotel::hotel.track_stock') }}</span>
                        <span class="text-xs text-slate-500">{{ __('hotel::hotel.track_stock_help') }}</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="track_stock" value="1" class="sr-only peer" x-model="tracked" @change="if (! tracked) returnable = false">
                        <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                    </label>
                </div>

                <div x-show="tracked" x-cloak class="space-y-5">
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <span class="block text-sm font-bold text-slate-800">{{ __('hotel::hotel.returnable') }}</span>
                            <span class="text-xs text-slate-500">{{ __('hotel::hotel.returnable_help') }}</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" name="is_returnable" value="1" class="sr-only peer" x-model="returnable">
                            <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                        </label>
                    </div>
                    <x-input-error :messages="$errors->get('is_returnable')" />

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @unless ($item->exists)
                            <div>
                                <x-input-label for="opening_stock" :value="__('hotel::hotel.opening_stock')" />
                                <x-text-input id="opening_stock" name="opening_stock" type="number" min="0" step="0.01" :value="old('opening_stock', 0)" />
                                <x-input-error :messages="$errors->get('opening_stock')" />
                            </div>
                        @else
                            <div>
                                <x-input-label :value="__('hotel::hotel.stock')" />
                                <p class="text-sm font-semibold text-slate-800 py-2.5">{{ $item->stock_qty + 0 }} {{ $item->unit }}
                                    <a href="{{ route('admin.hotel.stock.index', ['item' => $item->id]) }}" class="ml-2 text-xs font-semibold text-brand-700 hover:underline">{{ __('hotel::hotel.stock_ledger') }}</a>
                                </p>
                            </div>
                        @endunless
                        <div>
                            <x-input-label for="reorder_level" :value="__('hotel::hotel.reorder_level')" />
                            <x-text-input id="reorder_level" name="reorder_level" type="number" min="0" step="0.01" :value="old('reorder_level', $item->reorder_level)" />
                            <p class="text-2xs text-slate-400 mt-1">{{ __('hotel::hotel.reorder_level_help') }}</p>
                            <x-input-error :messages="$errors->get('reorder_level')" />
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    @include('hotel::partials.toggle', ['name' => 'is_active', 'label' => __('hotel::hotel.item_available'), 'checked' => old('is_active', $item->is_active)])
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.items.index')])
        </form>
    </div>
</x-app-layout>
