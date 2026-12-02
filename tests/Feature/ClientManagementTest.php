<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        return User::factory()->for($superClient)->withRole('super-admin')->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validClientPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Initech',
            'email' => 'info@initech.test',
            'timezone' => 'Asia/Dhaka',
            'primary_color' => '#0F766E',
            'is_active' => 1,
            'admin_name' => 'Bill Lumbergh',
            'admin_email' => 'bill@initech.test',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_super_admin_creates_a_client_with_default_roles_and_first_admin(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/clients', $this->validClientPayload())
            ->assertRedirect('/admin/clients');

        $client = Client::where('name', 'Initech')->firstOrFail();
        $this->assertFalse($client->is_super);
        $this->assertSame('#0F766E', $client->primary_color);
        $this->assertEqualsCanonicalizing(
            ['admin', 'manager', 'receptionist', 'user'],
            Role::forClient($client->id)->pluck('name')->all(),
        );

        $firstAdmin = User::where('email', 'bill@initech.test')->firstOrFail();
        $this->assertSame($client->id, $firstAdmin->client_id);
        $this->assertTrue($firstAdmin->hasRole('admin'));
        $this->assertTrue($firstAdmin->can('users.create'));
        $this->assertFalse($firstAdmin->can('clients.manage'));
    }

    public function test_logo_uploaded_when_creating_a_client_is_stored_and_linked(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin())
            ->post('/admin/clients', $this->validClientPayload([
                'logo' => UploadedFile::fake()->image('initech.png', 240, 60),
            ]))
            ->assertRedirect('/admin/clients');

        $client = Client::where('name', 'Initech')->firstOrFail();
        $this->assertStringStartsWith("clients/{$client->id}/", $client->logo);
        Storage::disk('public')->assertExists($client->logo);
        $this->assertSame(url('storage/'.$client->logo), $client->logo_url);
    }

    public function test_changing_a_clients_logo_replaces_the_old_file(): void
    {
        Storage::fake('public');
        $superAdmin = $this->superAdmin();
        $client = Client::factory()->create();

        $this->actingAs($superAdmin)->put("/admin/clients/{$client->id}", $this->validClientPayload([
            'name' => $client->name, 'logo' => UploadedFile::fake()->image('first.png'),
        ]))->assertRedirect('/admin/clients');
        $firstLogo = $client->fresh()->logo;

        $this->actingAs($superAdmin)->put("/admin/clients/{$client->id}", $this->validClientPayload([
            'name' => $client->name, 'logo' => UploadedFile::fake()->image('second.png'),
        ]))->assertRedirect('/admin/clients');
        $secondLogo = $client->fresh()->logo;

        $this->assertNotSame($firstLogo, $secondLogo);
        Storage::disk('public')->assertMissing($firstLogo);
        Storage::disk('public')->assertExists($secondLogo);
    }

    public function test_logo_larger_than_two_megabytes_is_rejected_with_a_message(): void
    {
        Storage::fake('public');
        $client = Client::factory()->create();

        $this->actingAs($this->superAdmin())
            ->put("/admin/clients/{$client->id}", $this->validClientPayload([
                'name' => $client->name, 'logo' => UploadedFile::fake()->image('huge.png')->size(3000),
            ]))
            ->assertSessionHasErrors(['logo' => 'The logo field must not be greater than 2048 kilobytes.']);

        $this->assertNull($client->fresh()->logo);
    }

    public function test_creating_a_client_requires_the_first_admin_account(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/clients', $this->validClientPayload([
                'admin_name' => '', 'admin_email' => '', 'admin_password' => '', 'admin_password_confirmation' => '',
            ]))
            ->assertSessionHasErrors(['admin_name', 'admin_email', 'admin_password']);

        $this->assertDatabaseMissing('clients', ['name' => 'Initech']);
    }

    public function test_super_admin_can_deactivate_a_client(): void
    {
        $client = Client::factory()->create();

        $this->actingAs($this->superAdmin())
            ->put("/admin/clients/{$client->id}", $this->validClientPayload(['name' => $client->name, 'is_active' => 0]))
            ->assertRedirect('/admin/clients');

        $this->assertFalse($client->fresh()->is_active);
    }

    public function test_the_super_client_stays_active_and_cannot_be_deleted(): void
    {
        $superAdmin = $this->superAdmin();
        $superClient = $superAdmin->client;

        $this->actingAs($superAdmin)
            ->put("/admin/clients/{$superClient->id}", $this->validClientPayload(['name' => $superClient->name, 'is_active' => 0]))
            ->assertRedirect('/admin/clients');
        $this->assertTrue($superClient->fresh()->is_active);

        $this->actingAs($superAdmin)->delete("/admin/clients/{$superClient->id}")->assertStatus(422);
        $this->assertNotSoftDeleted($superClient);
    }

    public function test_users_of_a_deleted_client_are_signed_out(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $clientUser = User::factory()->for($client)->withRole('admin')->create();

        $this->actingAs($this->superAdmin())->delete("/admin/clients/{$client->id}")->assertRedirect();
        $this->assertSoftDeleted($client);

        $this->actingAs($clientUser->fresh())->get('/admin')->assertRedirect('/login');
    }

    public function test_super_client_staff_without_clients_permission_cannot_manage_clients(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();
        $manager = User::factory()->for($superClient)->withRole('manager')->create();

        $this->actingAs($manager)->get('/admin/clients')->assertForbidden();
    }
}
