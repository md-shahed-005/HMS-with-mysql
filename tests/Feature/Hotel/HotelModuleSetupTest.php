<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use App\Services\ClientProvisioner;
use App\Support\ModulePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Models\HotelSetting;
use Tests\TestCase;

class HotelModuleSetupTest extends TestCase
{
    use RefreshDatabase;

    private function roleOf(Client $client, string $name): Role
    {
        return Role::forClient($client->id)->where('name', $name)->firstOrFail();
    }

    public function test_new_client_roles_receive_hotel_permissions(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $admin = $this->roleOf($client, 'admin');
        $manager = $this->roleOf($client, 'manager');
        $receptionist = $this->roleOf($client, 'receptionist');

        $this->assertTrue($admin->hasPermissionTo('hotel_settings.manage'));
        $this->assertTrue($manager->hasPermissionTo('rooms.manage'));
        $this->assertTrue($manager->hasPermissionTo('users.view'));
        $this->assertFalse($manager->hasPermissionTo('hotel_settings.manage'));
        $this->assertTrue($receptionist->hasPermissionTo('rooms.view'));
        $this->assertFalse($receptionist->hasPermissionTo('rooms.manage'));
        $this->assertFalse($this->roleOf($client, 'user')->hasPermissionTo('rooms.view'));
    }

    public function test_existing_admin_receives_a_newly_registered_module_permission_but_keeps_its_removals(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $admin = $this->roleOf($client, 'admin');
        $admin->revokePermissionTo('rooms.manage');

        app(ModulePermissions::class)->register(['laundry.manage']);
        (new ClientProvisioner)->provisionRoles($client);

        $admin = $this->roleOf($client, 'admin')->fresh();
        $this->assertTrue($admin->hasPermissionTo('laundry.manage'));
        $this->assertFalse($admin->hasPermissionTo('rooms.manage'));
        $this->assertFalse($this->roleOf($client, 'manager')->hasPermissionTo('laundry.manage'));
    }

    public function test_creating_a_client_creates_its_hotel_settings(): void
    {
        $client = app(ClientProvisioner::class)->create(
            ['name' => 'Sea View Hotel'],
            ['name' => 'Owner', 'email' => 'owner@seaview.test', 'password' => 'password123'],
        );

        $this->assertDatabaseHas('hotel_settings', [
            'client_id' => $client->id,
            'day_change_time' => '12:00:00',
            'vat_enabled' => false,
        ]);
    }

    public function test_database_seeder_runs_the_hotel_seeder(): void
    {
        $this->seed();

        $this->assertDatabaseHas('hotel_settings', ['client_id' => Client::super()->id]);
        $this->assertSame(Client::count(), HotelSetting::query()->withoutGlobalScopes()->count());
    }

    public function test_hotel_menu_is_shown_to_users_with_hotel_permissions_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs(User::factory()->for($client)->withRole('admin')->create())
            ->get('/admin')
            ->assertOk()
            ->assertSee(route('admin.hotel.rooms.index'))
            ->assertSee(route('admin.hotel.settings.edit'));

        $this->actingAs(User::factory()->for($client)->withRole('user')->create())
            ->get('/admin')
            ->assertOk()
            ->assertDontSee(route('admin.hotel.rooms.index'));
    }
}
