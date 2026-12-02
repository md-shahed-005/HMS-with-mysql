{{--
    Pick an existing boarder (search by name, phone, code, ID) or quick-add one with name + phone.
    Sends boarder_id, or new_boarder_name + new_boarder_phone, plus acknowledge_blacklist.
    Expects: $pickerId (unique on the page). Optional: $label.
--}}
@php
    $inputClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $oldPicked = old('boarder_id') ? \Modules\Hotel\Models\Boarder::query()->find(old('boarder_id')) : null;
@endphp

<div x-data="{
        mode: @js(old('new_boarder_name') ? 'new' : 'existing'),
        query: '',
        results: [],
        picked: @js($oldPicked ? ['id' => $oldPicked->id, 'name' => $oldPicked->name, 'phone' => $oldPicked->phone, 'code' => $oldPicked->code, 'is_blacklisted' => $oldPicked->is_blacklisted, 'blacklist_reason' => $oldPicked->blacklist_reason] : null),
        loading: false,
        async search() {
            if (this.query.trim().length < 2) { this.results = []; return; }
            this.loading = true;
            const response = await fetch(@js(route('admin.hotel.boarders.lookup')) + '?q=' + encodeURIComponent(this.query), { headers: { 'Accept': 'application/json' } });
            this.results = response.ok ? await response.json() : [];
            this.loading = false;
        },
        pick(boarder) { this.picked = boarder; this.results = []; this.query = ''; },
     }"
     class="space-y-3">
    <div class="flex items-center justify-between">
        <x-input-label :value="$label ?? __('hotel::hotel.boarder')" class="mb-0" />
        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-2xs font-semibold">
            <button type="button" @click="mode = 'existing'" :class="mode === 'existing' ? 'bg-white shadow-2xs text-slate-900' : 'text-slate-500'" class="px-2.5 py-1 rounded-md">{{ __('hotel::hotel.existing_boarder') }}</button>
            <button type="button" @click="mode = 'new'; picked = null" :class="mode === 'new' ? 'bg-white shadow-2xs text-slate-900' : 'text-slate-500'" class="px-2.5 py-1 rounded-md">{{ __('hotel::hotel.new_boarder') }}</button>
        </div>
    </div>

    <template x-if="mode === 'existing'">
        <div class="space-y-2">
            <input type="hidden" name="boarder_id" :value="picked ? picked.id : ''">

            <div x-show="picked" class="flex items-center justify-between rounded-lg border px-3 py-2"
                 :class="picked && picked.is_blacklisted ? 'border-rose-300 bg-rose-50' : 'border-brand-200 bg-brand-50/50'">
                <div class="text-sm">
                    <span class="font-bold text-slate-900" x-text="picked?.name"></span>
                    <span class="text-xs text-slate-500" x-text="picked ? picked.phone + ' · ' + picked.code : ''"></span>
                    <div x-show="picked?.is_blacklisted" class="text-2xs font-semibold text-rose-700">
                        {{ __('hotel::hotel.blacklisted') }}: <span x-text="picked?.blacklist_reason"></span>
                    </div>
                </div>
                <button type="button" @click="picked = null" class="text-2xs font-semibold text-slate-500 hover:text-slate-800">{{ __('hotel::hotel.change') }}</button>
            </div>

            <div x-show="! picked" class="relative">
                <input id="{{ $pickerId }}-search" type="search" x-model="query" @input.debounce.300ms="search" autocomplete="off"
                       placeholder="{{ __('hotel::hotel.boarder_search_placeholder') }}" class="{{ $inputClass }}">
                <ul x-show="results.length" x-cloak class="absolute z-20 mt-1 w-full max-h-64 overflow-auto rounded-lg border border-slate-200 bg-white shadow-lg">
                    <template x-for="boarder in results" :key="boarder.id">
                        <li>
                            <button type="button" @click="pick(boarder)" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-slate-50">
                                <span><span class="font-semibold" x-text="boarder.name"></span> <span class="text-xs text-slate-500" x-text="boarder.phone"></span></span>
                                <span x-show="boarder.is_blacklisted" class="text-3xs font-bold uppercase text-rose-600">{{ __('hotel::hotel.blacklisted') }}</span>
                            </button>
                        </li>
                    </template>
                </ul>
                <p x-show="query.length >= 2 && ! loading && ! results.length" x-cloak class="mt-1 text-2xs text-slate-500">
                    {{ __('hotel::hotel.no_boarder_found') }}
                    <button type="button" @click="mode = 'new'" class="font-semibold text-brand-700 underline">{{ __('hotel::hotel.new_boarder') }}</button>
                </p>
            </div>

            <label x-show="picked?.is_blacklisted" x-cloak class="flex items-center gap-2 text-xs font-semibold text-rose-700">
                <input type="checkbox" name="acknowledge_blacklist" value="1" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500">
                {{ __('hotel::hotel.acknowledge_blacklist') }}
            </label>
        </div>
    </template>

    <template x-if="mode === 'new'">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <input type="text" name="new_boarder_name" value="{{ old('new_boarder_name') }}" maxlength="255" placeholder="{{ __('admin.name') }}" class="{{ $inputClass }}">
            <input type="tel" name="new_boarder_phone" value="{{ old('new_boarder_phone') }}" placeholder="01XXXXXXXXX" class="{{ $inputClass }}">
        </div>
    </template>

    <x-input-error :messages="array_merge($errors->get('boarder_id'), $errors->get('new_boarder_name'), $errors->get('new_boarder_phone'), $errors->get('acknowledge_blacklist'))" />
</div>
