<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.item-categories.index'),
            'title' => ($category->exists ? __('admin.edit') : __('admin.new')).' '.__('hotel::hotel.item_category'),
        ])

        <form method="POST" action="{{ $category->exists ? route('admin.hotel.item-categories.update', $category) : route('admin.hotel.item-categories.store') }}" class="space-y-6">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="md:col-span-2">
                    <x-input-label for="name" :value="__('admin.name')" />
                    <x-text-input id="name" name="name" type="text" required maxlength="100" :value="old('name', $category->name)" />
                    <x-input-error :messages="$errors->get('name')" />
                </div>
                <div>
                    <x-input-label for="sort_order" :value="__('hotel::hotel.sort_order')" />
                    <x-text-input id="sort_order" name="sort_order" type="number" min="0" :value="old('sort_order', $category->sort_order ?? 0)" />
                    <x-input-error :messages="$errors->get('sort_order')" />
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.item-categories.index')])
        </form>
    </div>
</x-app-layout>
