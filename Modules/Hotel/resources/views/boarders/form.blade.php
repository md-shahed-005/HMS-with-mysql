@php
    $selectClass = 'w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10';
    $documentLimits = config('hotel.boarder_documents');
    $removeDocuments = array_map('intval', old('remove_documents', []));
@endphp

<x-app-layout>
    <div class="max-w-4xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => $boarder->exists ? route('admin.hotel.boarders.show', $boarder) : route('admin.hotel.boarders.index'),
            'title' => ($boarder->exists ? __('admin.edit') : __('admin.new')).' '.__('hotel::hotel.boarder'),
            'intro' => $boarder->exists ? $boarder->code : __('hotel::hotel.only_name_phone_required'),
        ])

        <form method="POST"
              enctype="multipart/form-data"
              action="{{ $boarder->exists ? route('admin.hotel.boarders.update', $boarder) : route('admin.hotel.boarders.store') }}"
              x-data="{ photoPreview: @js($boarder->photo_url), blacklisted: @js((bool) old('is_blacklisted', $boarder->is_blacklisted)) }"
              class="space-y-6">
            @csrf
            @if ($boarder->exists)
                @method('PUT')
            @endif

            {{-- BASIC --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.basic_details') }}</h2>

                <div class="flex flex-col sm:flex-row sm:items-center gap-5 p-4 rounded-xl bg-slate-50/70 border border-slate-100">
                    <img :src="photoPreview" alt="" class="h-20 w-20 rounded-full object-cover ring-4 ring-white shadow-md shrink-0">
                    <div class="space-y-1.5">
                        <x-input-label for="photo" :value="__('hotel::hotel.photo')" />
                        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                               @change="photoPreview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : photoPreview"
                               class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-white file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 file:ring-1 file:ring-slate-300">
                        @if ($boarder->photo)
                            <label class="flex items-center gap-1.5 text-2xs font-semibold text-rose-700">
                                <input type="checkbox" name="remove_photo" value="1" class="h-3 w-3 rounded border-slate-300 text-rose-600">
                                {{ __('hotel::hotel.remove_photo') }}
                            </label>
                        @endif
                        <x-input-error :messages="$errors->get('photo')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="name" :value="__('admin.name').' *'" />
                        <x-text-input id="name" name="name" type="text" required maxlength="255" :value="old('name', $boarder->name)" />
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div>
                        <x-input-label for="phone" :value="__('admin.phone').' *'" />
                        <x-text-input id="phone" name="phone" type="tel" required :value="old('phone', $boarder->phone)" placeholder="01XXXXXXXXX" />
                        <x-input-error :messages="$errors->get('phone')" />
                    </div>

                    <div>
                        <x-input-label for="alt_phone" :value="__('hotel::hotel.alt_phone')" />
                        <x-text-input id="alt_phone" name="alt_phone" type="tel" :value="old('alt_phone', $boarder->alt_phone)" />
                        <x-input-error :messages="$errors->get('alt_phone')" />
                    </div>

                    <div>
                        <x-input-label for="email" :value="__('admin.email')" />
                        <x-text-input id="email" name="email" type="email" :value="old('email', $boarder->email)" />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div>
                        <x-input-label for="gender" :value="__('hotel::hotel.gender_label')" />
                        <select id="gender" name="gender" class="{{ $selectClass }}">
                            <option value=""></option>
                            @foreach ($genders as $gender)
                                <option value="{{ $gender->value }}" @selected(old('gender', $boarder->gender?->value) === $gender->value)>{{ $gender->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('gender')" />
                    </div>

                    <div>
                        <x-input-label for="date_of_birth" :value="__('hotel::hotel.date_of_birth')" />
                        <x-text-input id="date_of_birth" name="date_of_birth" type="date" :value="old('date_of_birth', $boarder->date_of_birth?->format('Y-m-d'))" />
                        <x-input-error :messages="$errors->get('date_of_birth')" />
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="occupation" :value="__('hotel::hotel.occupation')" />
                        <x-text-input id="occupation" name="occupation" type="text" :value="old('occupation', $boarder->occupation)" />
                        <x-input-error :messages="$errors->get('occupation')" />
                    </div>
                </div>
            </div>

            {{-- IDENTITY --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.identity') }}</h2>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.identity_help') }}</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="id_type" :value="__('hotel::hotel.id_document')" />
                        <select id="id_type" name="id_type" class="{{ $selectClass }}">
                            <option value=""></option>
                            @foreach ($idTypes as $idType)
                                <option value="{{ $idType->value }}" @selected(old('id_type', $boarder->id_type?->value) === $idType->value)>{{ $idType->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('id_type')" />
                    </div>

                    <div>
                        <x-input-label for="id_number" :value="__('hotel::hotel.id_number')" />
                        <x-text-input id="id_number" name="id_number" type="text" maxlength="30" :value="old('id_number', $boarder->id_number)" />
                        <x-input-error :messages="$errors->get('id_number')" />
                    </div>
                </div>

                {{-- DOCUMENTS (private) --}}
                <div class="space-y-3">
                    <x-input-label for="documents" :value="__('hotel::hotel.id_scans')" />

                    @if ($boarder->exists && $boarder->attachments->isNotEmpty())
                        <ul class="divide-y divide-slate-100 rounded-lg border border-slate-200">
                            @foreach ($boarder->attachments as $document)
                                <li class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                                    <a href="{{ route('admin.hotel.boarders.documents.show', [$boarder, $document]) }}" target="_blank" class="truncate font-semibold text-brand-700 hover:underline">{{ $document->original_name }}</a>
                                    <label class="flex items-center gap-1.5 shrink-0 font-semibold text-rose-700">
                                        <input type="checkbox" name="remove_documents[]" value="{{ $document->id }}" class="h-3 w-3 rounded border-slate-300 text-rose-600" @checked(in_array($document->id, $removeDocuments, true))>
                                        {{ __('hotel::hotel.remove') }}
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <input id="documents" name="documents[]" type="file" multiple accept=".pdf,image/jpeg,image/png,image/webp"
                           class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                    <p class="text-2xs text-slate-400">{{ __('hotel::hotel.documents_help', ['max' => $documentLimits['max_files'], 'size' => $documentLimits['max_kb'] / 1024]) }}</p>
                    <x-input-error :messages="$errors->get('documents')" />
                    <x-input-error :messages="$errors->get('documents.*')" />
                </div>
            </div>

            {{-- ADDRESS & EMERGENCY --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.address_and_contact') }}</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input-label for="present_address" :value="__('hotel::hotel.present_address')" />
                        <textarea id="present_address" name="present_address" rows="2" class="{{ $selectClass }}">{{ old('present_address', $boarder->present_address) }}</textarea>
                        <x-input-error :messages="$errors->get('present_address')" />
                    </div>

                    <div>
                        <x-input-label for="permanent_address" :value="__('hotel::hotel.permanent_address')" />
                        <textarea id="permanent_address" name="permanent_address" rows="2" class="{{ $selectClass }}">{{ old('permanent_address', $boarder->permanent_address) }}</textarea>
                        <x-input-error :messages="$errors->get('permanent_address')" />
                    </div>

                    <div>
                        <x-input-label for="emergency_contact_name" :value="__('hotel::hotel.emergency_contact_name')" />
                        <x-text-input id="emergency_contact_name" name="emergency_contact_name" type="text" :value="old('emergency_contact_name', $boarder->emergency_contact_name)" />
                        <x-input-error :messages="$errors->get('emergency_contact_name')" />
                    </div>

                    <div>
                        <x-input-label for="emergency_contact_phone" :value="__('hotel::hotel.emergency_contact_phone')" />
                        <x-text-input id="emergency_contact_phone" name="emergency_contact_phone" type="tel" :value="old('emergency_contact_phone', $boarder->emergency_contact_phone)" />
                        <x-input-error :messages="$errors->get('emergency_contact_phone')" />
                    </div>
                </div>
            </div>

            {{-- BLACKLIST & NOTES --}}
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-5">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <span class="block text-sm font-bold text-slate-800">{{ __('hotel::hotel.blacklist') }}</span>
                        <span class="text-xs text-slate-500">{{ __('hotel::hotel.blacklist_help') }}</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer shrink-0">
                        <input type="checkbox" name="is_blacklisted" value="1" class="sr-only peer" x-model="blacklisted">
                        <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-500"></div>
                    </label>
                </div>

                <div x-show="blacklisted" x-cloak>
                    <x-input-label for="blacklist_reason" :value="__('hotel::hotel.blacklist_reason')" />
                    <x-text-input id="blacklist_reason" name="blacklist_reason" type="text" maxlength="255" :value="old('blacklist_reason', $boarder->blacklist_reason)" />
                    <x-input-error :messages="$errors->get('blacklist_reason')" />
                </div>

                <div>
                    <x-input-label for="notes" :value="__('hotel::hotel.notes')" />
                    <textarea id="notes" name="notes" rows="3" class="{{ $selectClass }}">{{ old('notes', $boarder->notes) }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" />
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => $boarder->exists ? route('admin.hotel.boarders.show', $boarder) : route('admin.hotel.boarders.index')])
        </form>
    </div>
</x-app-layout>
