@php
    $details = [
        __('admin.phone') => $boarder->phone,
        __('hotel::hotel.alt_phone') => $boarder->alt_phone,
        __('admin.email') => $boarder->email,
        __('hotel::hotel.gender_label') => $boarder->gender?->label(),
        __('hotel::hotel.date_of_birth') => $boarder->date_of_birth?->format('d M Y'),
        __('hotel::hotel.occupation') => $boarder->occupation,
        __('hotel::hotel.id_document') => $boarder->id_type ? $boarder->id_type->label().' · '.$boarder->id_number : null,
        __('hotel::hotel.present_address') => $boarder->present_address,
        __('hotel::hotel.permanent_address') => $boarder->permanent_address,
        __('hotel::hotel.emergency_contact_name') => $boarder->emergency_contact_name,
        __('hotel::hotel.emergency_contact_phone') => $boarder->emergency_contact_phone,
    ];
@endphp

<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <a href="{{ route('admin.hotel.boarders.index') }}" class="p-2 rounded-xl border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" /></svg>
                </a>
                <img src="{{ $boarder->photo_url }}" alt="" class="h-16 w-16 rounded-full object-cover ring-4 ring-white shadow-md">
                <div>
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">{{ $boarder->name }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $boarder->code }} · {{ __('hotel::hotel.since', ['date' => $boarder->created_at->format('d M Y')]) }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @can('boarders.update')
                    <a href="{{ route('admin.hotel.boarders.edit', $boarder) }}"
                       class="inline-flex items-center px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 text-white text-xs font-bold shadow-sm shadow-brand-600/30">{{ __('admin.edit') }}</a>
                @endcan
                @can('boarders.delete')
                    <form method="POST" action="{{ route('admin.hotel.boarders.destroy', $boarder) }}" onsubmit="return confirm('{{ __('admin.confirm') }}')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 bg-white text-rose-700 hover:bg-rose-50 text-xs font-semibold">{{ __('admin.delete') }}</button>
                    </form>
                @endcan
            </div>
        </div>

        @if ($boarder->is_blacklisted)
            <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                <span class="font-bold">{{ __('hotel::hotel.blacklisted') }}:</span> {{ $boarder->blacklist_reason }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-5 text-sm">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                            <dd class="mt-1 text-slate-800 whitespace-pre-line">{{ filled($value) ? $value : '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($boarder->notes)
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <div class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.notes') }}</div>
                        <p class="mt-1 text-sm text-slate-700 whitespace-pre-line">{{ $boarder->notes }}</p>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-3">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.id_scans') }}</h2>
                @forelse ($boarder->attachments as $document)
                    <a href="{{ route('admin.hotel.boarders.documents.show', [$boarder, $document]) }}" target="_blank"
                       class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-brand-300 hover:text-brand-700">
                        <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>
                        <span class="truncate">{{ $document->original_name }}</span>
                    </a>
                @empty
                    <p class="text-xs text-slate-400">{{ __('hotel::hotel.no_documents') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
