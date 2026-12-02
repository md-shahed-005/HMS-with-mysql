<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Hotel\Models\Room;
use Tests\TestCase;

class RoomMediaTest extends TestCase
{
    use RefreshDatabase;

    private function adminOf(Client $client): User
    {
        return User::factory()->for($client)->withRole('admin')->create();
    }

    /** @return array<string, mixed> */
    private function roomPayload(Room $room, array $extra = []): array
    {
        return $extra + [
            'room_type_id' => $room->room_type_id,
            'room_number' => $room->room_number,
            'capacity' => $room->capacity,
            'status' => 'active',
        ];
    }

    public function test_room_saves_without_any_media(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, ['youtube_urls' => ['']]))
            ->assertSessionHasNoErrors();

        $this->assertNull($room->fresh()->youtube_videos);
        $this->assertSame(0, $room->attachments()->count());
    }

    public function test_admin_uploads_photos_a_video_and_youtube_links(): void
    {
        Storage::fake('public');
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, [
                'images' => [UploadedFile::fake()->image('bed.jpg'), UploadedFile::fake()->image('bath.png')],
                'videos' => [UploadedFile::fake()->create('tour.mp4', 2048, 'video/mp4')],
                'youtube_urls' => ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/shorts/aqz-KE-bpKQ'],
            ]))
            ->assertRedirect(route('admin.hotel.rooms.show', $room));

        $room->refresh();
        $this->assertSame(['dQw4w9WgXcQ', 'aqz-KE-bpKQ'], $room->youtube_videos);
        $this->assertCount(2, $room->images);
        $this->assertCount(1, $room->videos);
        Storage::disk('public')->assertExists($room->images->first()->path);
        $this->assertStringStartsWith("hotel/{$client->id}/rooms/{$room->id}/", $room->videos->first()->path);

        $this->actingAs($this->adminOf($client))
            ->get(route('admin.hotel.rooms.show', $room))
            ->assertOk()
            ->assertSee('https://www.youtube-nocookie.com/embed/aqz-KE-bpKQ')
            ->assertSee($room->images->first()->url);
    }

    public function test_link_that_is_not_youtube_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, ['youtube_urls' => ['https://vimeo.com/123456']]))
            ->assertSessionHasErrors(['youtube_urls.0' => 'This is not a YouTube video link.']);
    }

    public function test_file_that_is_not_a_video_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, [
                'videos' => [UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
            ]))
            ->assertSessionHasErrors('videos.0');

        $this->assertSame(0, $room->attachments()->count());
    }

    public function test_photo_limit_counts_photos_already_on_the_room(): void
    {
        Storage::fake('public');
        config(['hotel.room_media.max_images' => 2]);
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();
        app(FileUploadService::class)->attach($room, UploadedFile::fake()->image('old.jpg'), $room->mediaDirectory());

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, [
                'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
            ]))
            ->assertSessionHasErrors(['images' => 'A room can have at most 2 photos. Remove some first.']);

        $this->assertSame(1, $room->images()->count());
    }

    public function test_ticked_photo_is_removed_from_the_room_and_the_disk(): void
    {
        Storage::fake('public');
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();
        $photo = app(FileUploadService::class)->attach($room, UploadedFile::fake()->image('old.jpg'), $room->mediaDirectory());

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, ['remove_media' => [$photo->id]]))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($photo);
        Storage::disk('public')->assertMissing($photo->path);
    }

    public function test_media_of_another_room_cannot_be_removed(): void
    {
        Storage::fake('public');
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();
        $otherRoom = Room::factory()->create();
        $otherPhoto = app(FileUploadService::class)->attach($otherRoom, UploadedFile::fake()->image('theirs.jpg'), $otherRoom->mediaDirectory());

        $this->actingAs($this->adminOf($client))
            ->put(route('admin.hotel.rooms.update', $room), $this->roomPayload($room, ['remove_media' => [$otherPhoto->id]]))
            ->assertSessionHasNoErrors();

        $this->assertModelExists($otherPhoto);
        Storage::disk('public')->assertExists($otherPhoto->path);
    }
}
