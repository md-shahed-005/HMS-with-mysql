<?php

namespace Modules\Hotel\Http\Requests;

use App\Support\ClientContext;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;
use Modules\Hotel\Support\YouTube;

/**
 * Room details plus optional media: photos, video files and YouTube links.
 * `remove_media` lists attachment ids of this room that staff ticked for removal.
 */
class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $room = $this->route('room');
        $clientId = $this->targetClientId();
        $media = config('hotel.room_media');

        return [
            'room_type_id' => [
                'required', 'integer',
                Rule::exists('hotel_room_types', 'id')->where('client_id', $clientId)->whereNull('deleted_at'),
            ],
            'room_number' => [
                'required', 'string', 'max:20',
                Rule::unique('hotel_rooms', 'room_number')->where('client_id', $clientId)->ignore($room?->id),
            ],
            'block' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:20'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'daily_rate' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'features' => ['array'],
            'features.*' => ['string', Rule::in(config('hotel.room_features'))],
            'status' => ['required', Rule::enum(RoomStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],

            'images' => ['array', 'max:'.$media['max_images']],
            'images.*' => ['image', 'mimes:'.implode(',', $media['image_mimes']), 'max:'.$media['image_max_kb']],
            'videos' => ['array', 'max:'.$media['max_videos']],
            'videos.*' => ['file', 'mimetypes:'.implode(',', $media['video_mimetypes']), 'max:'.$media['video_max_kb']],
            'youtube_urls' => ['array', 'max:'.$media['max_youtube_videos']],
            'youtube_urls.*' => ['nullable', 'string', 'max:255', $this->youTubeRule()],
            'remove_media' => ['array'],
            'remove_media.*' => ['integer'],
        ];
    }

    /**
     * Check the totals after removals: kept media plus new uploads must stay within the limits.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $room = $this->route('room');

            if (! $room instanceof Room || $validator->errors()->isNotEmpty()) {
                return;
            }

            $removeIds = array_map('intval', $this->input('remove_media', []));
            $media = config('hotel.room_media');

            $keptImages = $room->images()->whereKeyNot($removeIds)->count();
            $keptVideos = $room->videos()->whereKeyNot($removeIds)->count();

            if ($keptImages + count($this->file('images', [])) > $media['max_images']) {
                $validator->errors()->add('images', __('hotel::hotel.too_many_images', ['max' => $media['max_images']]));
            }

            if ($keptVideos + count($this->file('videos', [])) > $media['max_videos']) {
                $validator->errors()->add('videos', __('hotel::hotel.too_many_videos', ['max' => $media['max_videos']]));
            }
        }];
    }

    /**
     * The room's own columns, with a blank capacity filled from the room type
     * and YouTube links turned into unique video ids.
     *
     * @return array<string, mixed>
     */
    public function roomAttributes(): array
    {
        $data = collect($this->validated())->except(['images', 'videos', 'youtube_urls', 'remove_media'])->all();

        $data['features'] ??= [];
        $data['capacity'] ??= RoomType::query()->withoutGlobalScopes()->findOrFail($data['room_type_id'])->default_capacity;

        $youTubeIds = collect($this->validated('youtube_urls', []))
            ->map(fn (?string $url): ?string => YouTube::idFrom($url))
            ->filter()
            ->unique()
            ->values()
            ->all();
        $data['youtube_videos'] = $youTubeIds ?: null;

        return $data;
    }

    /**
     * New photo and video files, in upload order.
     *
     * @return list<UploadedFile>
     */
    public function uploadedMedia(): array
    {
        return [...$this->file('images', []), ...$this->file('videos', [])];
    }

    /** @return list<int> */
    public function mediaToRemove(): array
    {
        return array_map('intval', $this->validated('remove_media', []));
    }

    private function youTubeRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (filled($value) && YouTube::idFrom($value) === null) {
                $fail(__('hotel::hotel.invalid_youtube_url'));
            }
        };
    }

    /** The client the room belongs to (or will be created in). */
    private function targetClientId(): ?int
    {
        return $this->route('room')?->client_id ?? app(ClientContext::class)->scopedClientId();
    }
}
