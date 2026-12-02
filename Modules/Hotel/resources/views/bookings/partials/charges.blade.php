{{--
    Charges of a booking: the list (void / return actions) and the add forms.
    Expects: $booking (charges loaded), $items, $manualChargeTypes, $chargesTotal, $halfDayRent, $currency, $isOpen, $activeSpans.
--}}
@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $occupantOptions = $booking->bookingRooms->flatMap->occupants->unique('boarder_id');
    $canOverridePrice = auth()->user()->can('charges.override_price');
    $canDiscount = auth()->user()->can('charges.discount');
@endphp

<div class="rounded-2xl bg-white border border-slate-200/80 shadow-xs overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.charges') }}</h3>
        <span class="text-sm font-extrabold text-slate-900">{{ $currency }}{{ number_format((float) $chargesTotal, 2) }}</span>
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm divide-y divide-slate-100">
            <thead class="bg-slate-50/80 text-2xs uppercase tracking-wider font-bold text-slate-500">
                <tr>
                    <th class="py-2.5 pl-5 pr-3">{{ __('hotel::hotel.description') }}</th>
                    <th class="px-3 py-2.5 text-right">{{ __('hotel::hotel.qty') }}</th>
                    <th class="px-3 py-2.5 text-right">{{ __('hotel::hotel.unit_price') }}</th>
                    <th class="px-3 py-2.5 text-right">{{ __('hotel::hotel.discount') }}</th>
                    <th class="px-3 py-2.5 text-right">{{ __('hotel::hotel.amount') }}</th>
                    <th class="py-2.5 pl-3 pr-5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($booking->charges as $charge)
                    <tr class="{{ $charge->isVoided() ? 'bg-slate-50 text-slate-400' : '' }}">
                        <td class="py-2.5 pl-5 pr-3">
                            <div class="font-semibold {{ $charge->isVoided() ? 'line-through' : 'text-slate-900' }}">{{ $charge->description }}</div>
                            <div class="text-2xs text-slate-400">
                                {{ $charge->type->label() }} · {{ $charge->charged_at->format('d M H:i') }}
                                @if ($charge->bookingRoom) · {{ __('hotel::hotel.room') }} {{ $charge->bookingRoom->room?->room_number }} @endif
                                @if ($charge->boarder) · {{ $charge->boarder->name }} @endif
                                @if ($charge->item?->is_returnable && ! $charge->isVoided())
                                    · <span class="{{ $charge->hasUnreturned() ? 'text-amber-600 font-semibold' : 'text-emerald-600' }}">{{ __('hotel::hotel.returned_of', ['returned' => $charge->returned_qty + 0, 'total' => $charge->quantity + 0]) }}</span>
                                @endif
                                @if ($charge->isVoided()) · {{ __('hotel::hotel.voided') }}: {{ $charge->void_reason }} @endif
                            </div>
                        </td>
                        <td class="px-3 py-2.5 text-right">{{ $charge->quantity + 0 }} <span class="text-2xs text-slate-400">{{ $charge->item?->unit }}</span></td>
                        <td class="px-3 py-2.5 text-right">{{ number_format((float) $charge->unit_price, 2) }}</td>
                        <td class="px-3 py-2.5 text-right">{{ (float) $charge->discount > 0 ? number_format((float) $charge->discount, 2) : '—' }}</td>
                        <td class="px-3 py-2.5 text-right font-semibold {{ $charge->isVoided() ? 'line-through' : 'text-slate-900' }}">{{ number_format((float) $charge->amount, 2) }}</td>
                        <td class="py-2.5 pl-3 pr-5 text-right whitespace-nowrap" x-data="{ open: null }">
                            @if ($isOpen && ! $charge->isVoided())
                                @if ($charge->hasUnreturned())
                                    @can('charges.create')
                                        <button type="button" @click="open = open === 'return' ? null : 'return'" class="text-2xs font-semibold text-emerald-700 hover:underline">{{ __('hotel::hotel.mark_returned') }}</button>
                                    @endcan
                                @endif
                                @can('charges.void')
                                    <button type="button" @click="open = open === 'void' ? null : 'void'" class="ml-2 text-2xs font-semibold text-rose-600 hover:underline">{{ __('hotel::hotel.void') }}</button>
                                @endcan

                                <form x-show="open === 'return'" x-cloak method="POST" action="{{ route('admin.hotel.bookings.charges.return', [$booking, $charge]) }}" class="mt-2 flex items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="number" name="quantity" min="0.01" step="0.01" max="{{ $charge->outstandingQuantity() }}" value="{{ $charge->outstandingQuantity() + 0 }}" required class="w-20 rounded-lg border-slate-300 py-1 text-xs">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-2xs font-semibold">{{ __('admin.save') }}</button>
                                </form>
                                <form x-show="open === 'void'" x-cloak method="POST" action="{{ route('admin.hotel.bookings.charges.void', [$booking, $charge]) }}" class="mt-2 flex items-center justify-end gap-1.5">
                                    @csrf
                                    <input type="text" name="void_reason" required maxlength="255" placeholder="{{ __('hotel::hotel.void_reason') }}" class="w-40 rounded-lg border-slate-300 py-1 text-xs">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 text-white text-2xs font-semibold">{{ __('hotel::hotel.void') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-xs text-slate-400">{{ __('hotel::hotel.no_charges') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($isOpen)
        @can('charges.create')
            <div class="border-t border-slate-100 p-5 space-y-5" x-data="{ tab: 'item' }">
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-2xs font-semibold">
                    <button type="button" @click="tab = 'item'" :class="tab === 'item' ? 'bg-white shadow-2xs text-slate-900' : 'text-slate-500'" class="px-3 py-1 rounded-md">{{ __('hotel::hotel.add_item') }}</button>
                    <button type="button" @click="tab = 'manual'" :class="tab === 'manual' ? 'bg-white shadow-2xs text-slate-900' : 'text-slate-500'" class="px-3 py-1 rounded-md">{{ __('hotel::hotel.add_other_charge') }}</button>
                </div>

                {{-- INVENTORY ITEM --}}
                <form x-show="tab === 'item'" method="POST" action="{{ route('admin.hotel.bookings.charges.store', $booking) }}"
                      x-data="{ itemId: @js((string) old('item_id', '')), prices: @js($items->mapWithKeys(fn ($item) => [$item->id => $item->price])) }"
                      class="grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
                    @csrf
                    <div class="col-span-2 md:col-span-2">
                        <x-input-label for="charge_item" :value="__('hotel::hotel.item')" />
                        <select id="charge_item" name="item_id" x-model="itemId" required class="{{ $inputClass }}">
                            <option value=""></option>
                            @foreach ($items->groupBy(fn ($item) => $item->category?->name) as $categoryName => $categoryItems)
                                <optgroup label="{{ $categoryName }}">
                                    @foreach ($categoryItems as $item)
                                        <option value="{{ $item->id }}">
                                            {{ $item->name }} · {{ $currency }}{{ number_format((float) $item->price, 2) }}/{{ $item->unit }}
                                            @if ($item->track_stock) ({{ __('hotel::hotel.in_stock', ['qty' => $item->stock_qty + 0]) }}) @endif
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-input-label for="charge_qty" :value="__('hotel::hotel.qty')" />
                        <input id="charge_qty" type="number" name="quantity" min="0.01" step="0.01" value="{{ old('quantity', 1) }}" required class="{{ $inputClass }}">
                    </div>
                    <div>
                        <x-input-label for="charge_price" :value="__('hotel::hotel.unit_price')" />
                        <input id="charge_price" type="number" name="unit_price" min="0" step="0.01" :value="prices[itemId] ?? ''" @disabled(! $canOverridePrice) class="{{ $inputClass }} disabled:bg-slate-50">
                    </div>
                    <div>
                        <x-input-label for="charge_discount" :value="__('hotel::hotel.discount')" />
                        <input id="charge_discount" type="number" name="discount" min="0" step="0.01" value="{{ old('discount', 0) }}" @disabled(! $canDiscount) class="{{ $inputClass }} disabled:bg-slate-50">
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('hotel::hotel.add') }}</button>
                    </div>
                    @include('hotel::bookings.partials.charge-target')
                </form>

                {{-- MANUAL LINE (early check-in, late check-out, damage, other) --}}
                <form x-show="tab === 'manual'" x-cloak method="POST" action="{{ route('admin.hotel.bookings.charges.manual', $booking) }}"
                      x-data="{ type: @js(old('type', 'other')), description: @js(old('description', '')), price: @js(old('unit_price', '')) }"
                      class="space-y-3">
                    @csrf
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="type = 'early_check_in'; description = @js(__('hotel::hotel.charge_type.early_check_in')); price = @js($halfDayRent)"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-2xs font-semibold text-slate-700 hover:bg-slate-50">+ {{ __('hotel::hotel.charge_type.early_check_in') }}</button>
                        <button type="button" @click="type = 'late_check_out'; description = @js(__('hotel::hotel.charge_type.late_check_out')); price = @js($halfDayRent)"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-2xs font-semibold text-slate-700 hover:bg-slate-50">+ {{ __('hotel::hotel.charge_type.late_check_out') }}</button>
                        <span class="self-center text-2xs text-slate-400">{{ __('hotel::hotel.half_day_hint', ['amount' => $currency.number_format((float) $halfDayRent, 2)]) }}</span>
                    </div>
                    <div class="grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
                        <div>
                            <x-input-label for="manual_type" :value="__('hotel::hotel.type')" />
                            <select id="manual_type" name="type" x-model="type" class="{{ $inputClass }}">
                                @foreach ($manualChargeTypes as $chargeType)
                                    <option value="{{ $chargeType->value }}">{{ $chargeType->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-2">
                            <x-input-label for="manual_description" :value="__('hotel::hotel.description')" />
                            <input id="manual_description" type="text" name="description" x-model="description" required maxlength="255" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <x-input-label for="manual_price" :value="__('hotel::hotel.amount')" />
                            <input id="manual_price" type="number" name="unit_price" x-model="price" min="0" step="0.01" required class="{{ $inputClass }}">
                            <input type="hidden" name="quantity" value="1">
                        </div>
                        <div>
                            <x-input-label for="manual_discount" :value="__('hotel::hotel.discount')" />
                            <input id="manual_discount" type="number" name="discount" min="0" step="0.01" value="0" @disabled(! $canDiscount) class="{{ $inputClass }} disabled:bg-slate-50">
                        </div>
                        <div>
                            <button type="submit" class="w-full px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">{{ __('hotel::hotel.add') }}</button>
                        </div>
                        @include('hotel::bookings.partials.charge-target')
                    </div>
                </form>

                <x-input-error :messages="array_merge($errors->get('item_id'), $errors->get('quantity'), $errors->get('unit_price'), $errors->get('discount'), $errors->get('description'), $errors->get('type'), $errors->get('void_reason'))" />
            </div>
        @endcan
    @endif
</div>
