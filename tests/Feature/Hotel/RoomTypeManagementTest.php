<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoomTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'admin'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    public function test_admin_creates_a_room_type(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.room-types.store'), [
                'name' => 'Deluxe Double',
                'default_capacity' => 2,
                'default_daily_rate' => '2500',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.hotel.room-types.index'));

        $this->assertDatabaseHas('hotel_room_types', [
            'client_id' => $client->id,
            'name' => 'Deluxe Double',
            'default_capacity' => 2,
            'default_daily_rate' => 2500,
            'is_active' => true,
        ]);
    }

    public function test_name_must_be_unique_within_the_client_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        RoomType::factory()->for($client)->create(['name' => 'Single']);
        RoomType::factory()->for(Client::factory())->create(['name' => 'Family']);
        $admin = $this->userOf($client);
        $payload = ['default_capacity' => 1, 'default_daily_rate' => 1000];

        $this->actingAs($admin)
            ->post(route('admin.hotel.room-types.store'), ['name' => 'Single'] + $payload)
            ->assertSessionHasErrors(['name' => 'The name has already been taken.']);

        $this->actingAs($admin)
            ->post(route('admin.hotel.room-types.store'), ['name' => 'Family'] + $payload)
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('hotel_room_types', ['client_id' => $client->id, 'name' => 'Family']);
    }

    public function test_list_shows_only_room_types_of_own_client(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        RoomType::factory()->for($client)->create(['name' => 'Ours Deluxe']);
        RoomType::factory()->for(Client::factory())->create(['name' => 'Theirs Suite']);

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->get(route('admin.hotel.room-types.index'))
            ->assertOk()
            ->assertSee('Ours Deluxe')
            ->assertDontSee('Theirs Suite');
    }

    public function test_room_type_with_rooms_cannot_be_deleted(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $roomType = RoomType::factory()->for($client)->create();
        Room::factory()->for($client)->create(['room_type_id' => $roomType->id]);

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.room-types.destroy', $roomType))
            ->assertSessionHas('error', 'This room type still has rooms. Move or delete them first.');

        $this->assertNotSoftDeleted($roomType);
    }

    public function test_unused_room_type_is_soft_deleted(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $roomType = RoomType::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.room-types.destroy', $roomType))
            ->assertSessionHas('status');

        $this->assertSoftDeleted($roomType);
    }

    public function test_receptionist_cannot_create_room_types(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->post(route('admin.hotel.room-types.store'), ['name' => 'Single', 'default_capacity' => 1, 'default_daily_rate' => 1000])
            ->assertForbidden();

        $this->assertDatabaseMissing('hotel_room_types', ['name' => 'Single']);
    }

    public static function roomTypeEndpoints(): array
    {
        return [
            'edit form' => ['get', 'admin.hotel.room-types.edit'],
            'update' => ['put', 'admin.hotel.room-types.update'],
            'delete' => ['delete', 'admin.hotel.room-types.destroy'],
        ];
    }

    #[DataProvider('roomTypeEndpoints')]
    public function test_room_type_of_another_client_is_not_found(string $method, string $routeName): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherRoomType = RoomType::factory()->for(Client::factory())->create(['name' => 'Original']);

        $this->actingAs($this->userOf($client))
            ->{$method}(route($routeName, $otherRoomType->id), ['name' => 'Hijacked', 'default_capacity' => 1, 'default_daily_rate' => 1])
            ->assertNotFound();

        $this->assertDatabaseHas('hotel_room_types', ['id' => $otherRoomType->id, 'name' => 'Original', 'deleted_at' => null]);
    }
}
