@use('Modules\Hotel\Support\YouTube')
@php
    $youTubeIds = $room->youtube_videos ?? [];
    $hasMedia = $room->images->isNotEmpty() || $room->videos->isNotEmpty() || $youTubeIds !== [];
@endphp

<x-app-layout>
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            @include('hotel::partials.form-header', [
                'backUrl' => route('admin.hotel.rooms.index'),
                'title' => __('hotel::hotel.room').' '.$room->room_number,
                'intro' => $room->roomType?->name,
            ])

            @can('rooms.manage')
                <a href="{{ route('admin.hotel.rooms.edit', $room) }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-brand-600 to-brand-700 hover:from-brand-500 hover:to-brand-600 text-white text-xs font-bold shadow-sm shadow-brand-600/30">
                    {{ __('admin.edit') }}
                </a>
            @endcan
        </div>

        {{-- DETAILS --}}
        <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs">
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-5 text-sm">
                <div>
                    <dt class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('admin.status') }}</dt>
                    <dd class="mt-1"><span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-semibold border {{ $room->status->badgeClasses() }}">{{ $room->status->label() }}</span></dd>
                </div>
                <div>
                    <dt class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.daily_rate') }}</dt>
                    <dd class="mt-1 font-semibold text-slate-900">{{ $currency }}{{ number_format((float) $room->effectiveDailyRate(), 2) }}</dd>
                </div>
                <div>
                    <dt class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.capacity') }}</dt>
                    <dd class="mt-1 text-slate-800">{{ $room->capacity }} {{ __('hotel::hotel.guests') }}</dd>
                </div>
                <div>
                    <dt class="text-2xs font-bold uppercase tracking-wider text-slate-400">{{ __('hotel::hotel.block') }} / {{ __('hotel::hotel.floor') }}</dt>
                    <dd class="mt-1 text-slate-800">{{ $room->block ?? '—' }} / {{ $room->floor ?? '—' }}</dd>
                </div>
            </dl>

            @if ($room->features)
                <div class="flex flex-wrap gap-1.5 mt-5">
                    @foreach ($room->features as $feature)
                        <span class="inline-flex px-2 py-0.5 rounded-md text-2xs font-semibold bg-slate-100 text-slate-700">{{ __('hotel::hotel.feature.'.$feature) }}</span>
                    @endforeach
                </div>
            @endif

            @if ($room->notes)
                <p class="mt-5 text-sm text-slate-600 whitespace-pre-line">{{ $room->notes }}</p>
            @endif
        </div>

        {{-- MEDIA --}}
        @if (! $hasMedia)
            <div class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">{{ __('hotel::hotel.no_media_yet') }}</div>
        @endif

        @if ($room->images->isNotEmpty())
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4"
                 x-data="{ current: @js($room->images->first()->url) }">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.photos') }}</h2>
                <img :src="current" src="{{ $room->images->first()->url }}" alt="{{ __('hotel::hotel.room') }} {{ $room->room_number }}"
                     class="w-full max-h-[28rem] rounded-xl object-contain bg-slate-100">
                @if ($room->images->count() > 1)
                    <div class="grid grid-cols-4 sm:grid-cols-6 md:grid-cols-8 gap-2">
                        @foreach ($room->images as $image)
                            <button type="button" @click="current = @js($image->url)" class="block">
                                <img src="{{ $image->url }}" alt="{{ $image->original_name }}"
                                     class="h-16 w-full rounded-lg object-cover ring-2" :class="current === @js($image->url) ? 'ring-brand-500' : 'ring-transparent'">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @if ($room->videos->isNotEmpty() || $youTubeIds !== [])
            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4">
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.videos') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($room->videos as $video)
                        <video src="{{ $video->url }}" controls preload="metadata" class="w-full rounded-xl bg-slate-900 aspect-video"></video>
                    @endforeach

                    @foreach ($youTubeIds as $youTubeId)
                        <iframe src="{{ YouTube::embedUrl($youTubeId) }}" title="YouTube video"
                                class="w-full rounded-xl aspect-video" loading="lazy"
                                allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen
                                referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
