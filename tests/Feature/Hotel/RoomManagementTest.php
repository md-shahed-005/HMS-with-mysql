<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\RoomStatus;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Models\RoomType;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'admin'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    public function test_admin_creates_a_room_that_takes_its_capacity_from_the_room_type(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $roomType = RoomType::factory()->for($client)->create(['default_capacity' => 3]);

        $response = $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.rooms.store'), [
                'room_type_id' => $roomType->id,
                'room_number' => '101',
                'block' => 'A',
                'floor' => '1',
                'capacity' => '',
                'daily_rate' => '',
                'features' => ['ac', 'wifi'],
                'status' => 'active',
            ]);

        $room = Room::query()->withoutGlobalScopes()->where('room_number', '101')->firstOrFail();
        $response->assertRedirect(route('admin.hotel.rooms.show', $room));
        $this->assertSame($client->id, $room->client_id);
        $this->assertSame(3, $room->capacity);
        $this->assertNull($room->daily_rate);
        $this->assertSame(['ac', 'wifi'], $room->features);
        $this->assertSame(RoomStatus::Active, $room->status);
    }

    public function test_room_without_its_own_rate_uses_the_room_type_rate(): void
    {
        $roomType = RoomType::factory()->create(['default_daily_rate' => 1800]);
        $roomWithoutRate = Room::factory()->for($roomType->client)->create(['room_type_id' => $roomType->id]);
        $roomWithRate = Room::factory()->for($roomType->client)->create(['room_type_id' => $roomType->id, 'daily_rate' => 2200]);

        $this->assertSame('1800.00', $roomWithoutRate->effectiveDailyRate());
        $this->assertSame('2200.00', $roomWithRate->effectiveDailyRate());
    }

    public function test_room_type_of_another_client_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $foreignRoomType = RoomType::factory()->for(Client::factory())->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.rooms.store'), ['room_type_id' => $foreignRoomType->id, 'room_number' => '101', 'status' => 'active'])
            ->assertSessionHasErrors(['room_type_id' => 'The selected room type id is invalid.']);

        $this->assertDatabaseMissing('hotel_rooms', ['room_number' => '101']);
    }

    public function test_room_number_must_be_unique_within_the_client_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $roomType = RoomType::factory()->for($client)->create();
        Room::factory()->for($client)->create(['room_type_id' => $roomType->id, 'room_number' => '101']);
        Room::factory()->create(['room_number' => '202']);
        $admin = $this->userOf($client);

        $this->actingAs($admin)
            ->post(route('admin.hotel.rooms.store'), ['room_type_id' => $roomType->id, 'room_number' => '101', 'status' => 'active'])
            ->assertSessionHasErrors(['room_number' => 'The room number has already been taken.']);

        $this->actingAs($admin)
            ->post(route('admin.hotel.rooms.store'), ['room_type_id' => $roomType->id, 'room_number' => '202', 'status' => 'active'])
            ->assertSessionHasNoErrors();
    }

    public function test_unknown_status_and_feature_are_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $roomType = RoomType::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.rooms.store'), [
                'room_type_id' => $roomType->id, 'room_number' => '101', 'status' => 'booked', 'features' => ['jacuzzi'],
            ])
            ->assertSessionHasErrors(['status', 'features.0']);
    }

    public function test_admin_puts_a_room_under_maintenance(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.rooms.update', $room), [
                'room_type_id' => $room->room_type_id,
                'room_number' => $room->room_number,
                'capacity' => 2,
                'status' => 'maintenance',
            ])
            ->assertRedirect(route('admin.hotel.rooms.show', $room));

        $this->assertSame(RoomStatus::Maintenance, $room->fresh()->status);
    }

    public function test_list_filters_by_status_and_hides_other_clients(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Room::factory()->for($client)->create(['room_number' => 'R-ACTIVE']);
        Room::factory()->for($client)->maintenance()->create(['room_number' => 'R-REPAIR']);
        Room::factory()->create(['room_number' => 'R-FOREIGN']);

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->get(route('admin.hotel.rooms.index', ['status' => 'maintenance']))
            ->assertOk()
            ->assertSee('R-REPAIR')
            ->assertDontSee('R-ACTIVE')
            ->assertDontSee('R-FOREIGN');
    }

    public function test_receptionist_cannot_change_rooms(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client, 'receptionist'))
            ->delete(route('admin.hotel.rooms.destroy', $room))
            ->assertForbidden();

        $this->assertNotSoftDeleted($room);
    }

    public function test_user_without_hotel_permissions_cannot_see_rooms(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client, 'user'))
            ->get(route('admin.hotel.rooms.index'))
            ->assertForbidden();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('admin.hotel.rooms.index'))->assertRedirect(route('login'));
    }

    public static function roomEndpoints(): array
    {
        return [
            'edit form' => ['get', 'admin.hotel.rooms.edit'],
            'update' => ['put', 'admin.hotel.rooms.update'],
            'delete' => ['delete', 'admin.hotel.rooms.destroy'],
        ];
    }

    #[DataProvider('roomEndpoints')]
    public function test_room_of_another_client_is_not_found(string $method, string $routeName): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherRoom = Room::factory()->create(['room_number' => 'ORIGINAL']);

        $this->actingAs($this->userOf($client))
            ->{$method}(route($routeName, $otherRoom->id), ['room_type_id' => $otherRoom->room_type_id, 'room_number' => 'HIJACKED', 'status' => 'active'])
            ->assertNotFound();

        $this->assertDatabaseHas('hotel_rooms', ['id' => $otherRoom->id, 'room_number' => 'ORIGINAL', 'deleted_at' => null]);
    }

    public function test_super_user_viewing_all_clients_cannot_create_rooms(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($superClient, 'super-admin'))
            ->get(route('admin.hotel.rooms.create'))
            ->assertRedirect(route('admin.hotel.rooms.index'))
            ->assertSessionHas('error');
    }
}
