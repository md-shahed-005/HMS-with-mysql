{{-- Optional room photos, video files and YouTube links. Expects: $room (with images and videos loaded when it exists). --}}
@php
    $mediaLimits = config('hotel.room_media');
    $existingImages = $room->exists ? $room->images : collect();
    $existingVideos = $room->exists ? $room->videos : collect();
    $removeMedia = array_map('intval', old('remove_media', []));
    $youTubeUrls = old('youtube_urls', collect($room->youtube_videos ?? [])->map(fn (string $id) => \Modules\Hotel\Support\YouTube::watchUrl($id))->all());
    $youTubeUrls = $youTubeUrls === [] ? [''] : array_values($youTubeUrls);
@endphp

<div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-6"
     x-data="{
         imagePreviews: [],
         videoNames: [],
         youTubeUrls: @js($youTubeUrls),
         maxYouTube: {{ $mediaLimits['max_youtube_videos'] }},
         previewImages(event) {
             this.imagePreviews = Array.from(event.target.files).map((file) => URL.createObjectURL(file));
         },
         listVideos(event) {
             this.videoNames = Array.from(event.target.files).map((file) => file.name);
         },
     }">
    <div>
        <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('hotel::hotel.photos_and_videos') }}</h2>
        <p class="text-xs text-slate-500 mt-0.5">{{ __('hotel::hotel.media_optional') }}</p>
    </div>

    {{-- PHOTOS --}}
    <div class="space-y-3">
        <x-input-label for="images" :value="__('hotel::hotel.photos')" />

        @if ($existingImages->isNotEmpty())
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3">
                @foreach ($existingImages as $image)
                    <label class="group relative block cursor-pointer">
                        <img src="{{ $image->url }}" alt="{{ $image->original_name }}" class="h-24 w-full rounded-lg object-cover ring-1 ring-slate-200">
                        @if ($loop->first)
                            <span class="absolute left-1 top-1 rounded bg-slate-900/70 px-1.5 py-0.5 text-3xs font-semibold text-white">{{ __('hotel::hotel.cover') }}</span>
                        @endif
                        <span class="absolute inset-x-1 bottom-1 flex items-center gap-1 rounded bg-white/90 px-1.5 py-0.5 text-3xs font-semibold text-rose-700">
                            <input type="checkbox" name="remove_media[]" value="{{ $image->id }}" class="h-3 w-3 rounded border-slate-300 text-rose-600 focus:ring-rose-500" @checked(in_array($image->id, $removeMedia, true))>
                            {{ __('hotel::hotel.remove') }}
                        </span>
                    </label>
                @endforeach
            </div>
        @endif

        <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" @change="previewImages"
               class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
        <p class="text-2xs text-slate-400">{{ __('hotel::hotel.photos_help', ['max' => $mediaLimits['max_images'], 'size' => $mediaLimits['image_max_kb'] / 1024]) }}</p>

        <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-3" x-show="imagePreviews.length" x-cloak>
            <template x-for="src in imagePreviews" :key="src">
                <img :src="src" alt="" class="h-24 w-full rounded-lg object-cover ring-2 ring-brand-200">
            </template>
        </div>

        <x-input-error :messages="$errors->get('images')" />
        <x-input-error :messages="$errors->get('images.*')" />
    </div>

    {{-- VIDEO FILES --}}
    <div class="space-y-3 pt-5 border-t border-slate-100">
        <x-input-label for="videos" :value="__('hotel::hotel.video_files')" />

        @if ($existingVideos->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach ($existingVideos as $video)
                    <div class="rounded-lg border border-slate-200 p-2 space-y-2">
                        <video src="{{ $video->url }}" controls preload="metadata" class="w-full rounded bg-slate-900 aspect-video"></video>
                        <label class="flex items-center gap-1.5 text-2xs font-semibold text-rose-700 cursor-pointer">
                            <input type="checkbox" name="remove_media[]" value="{{ $video->id }}" class="h-3 w-3 rounded border-slate-300 text-rose-600 focus:ring-rose-500" @checked(in_array($video->id, $removeMedia, true))>
                            {{ __('hotel::hotel.remove') }} <span class="truncate font-normal text-slate-500">{{ $video->original_name }}</span>
                        </label>
                    </div>
                @endforeach
            </div>
        @endif

        <input id="videos" name="videos[]" type="file" multiple accept="video/mp4,video/webm,video/quicktime" @change="listVideos"
               class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
        <p class="text-2xs text-slate-400">{{ __('hotel::hotel.videos_help', ['max' => $mediaLimits['max_videos'], 'size' => $mediaLimits['video_max_kb'] / 1024]) }}</p>
        <ul class="text-2xs text-slate-600 list-disc pl-5" x-show="videoNames.length" x-cloak>
            <template x-for="name in videoNames" :key="name"><li x-text="name"></li></template>
        </ul>

        <x-input-error :messages="$errors->get('videos')" />
        <x-input-error :messages="$errors->get('videos.*')" />
    </div>

    {{-- YOUTUBE --}}
    <div class="space-y-3 pt-5 border-t border-slate-100">
        <x-input-label :value="__('hotel::hotel.youtube_videos')" />

        <template x-for="(url, index) in youTubeUrls" :key="index">
            <div class="flex items-center gap-2">
                <input type="url" name="youtube_urls[]" x-model="youTubeUrls[index]" placeholder="https://www.youtube.com/watch?v=…"
                       class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10">
                <button type="button" @click="youTubeUrls.splice(index, 1); if (! youTubeUrls.length) youTubeUrls.push('')"
                        class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50" title="{{ __('hotel::hotel.remove') }}">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        </template>

        <button type="button" x-show="youTubeUrls.length < maxYouTube" @click="youTubeUrls.push('')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            {{ __('hotel::hotel.add_youtube_link') }}
        </button>
        <p class="text-2xs text-slate-400">{{ __('hotel::hotel.youtube_help', ['max' => $mediaLimits['max_youtube_videos']]) }}</p>

        <x-input-error :messages="$errors->get('youtube_urls')" />
        <x-input-error :messages="$errors->get('youtube_urls.*')" />
    </div>
</div>
