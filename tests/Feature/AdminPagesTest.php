<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveClientContext;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Renders every admin page for each kind of user, so a broken view or a
 * missing variable shows up as a failing test instead of a blank page.
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Client, 2: User}
     */
    private function setUpPlatform(): array
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();
        $superAdmin = User::factory()->for($superClient)->withRole('super-admin')->create();
        $client = Client::factory()->withDefaultRoles()->create(['name' => 'Acme <b>Bold</b>']);
        $clientAdmin = User::factory()->for($client)->withRole('admin')->create();
        $clientAdmin->update(['name' => 'Renamed']); // creates an activity entry

        return [$superAdmin, $client, $clientAdmin];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function clientPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'users' => ['/admin/users'],
            'new user' => ['/admin/users/create'],
            'roles' => ['/admin/roles'],
            'new role' => ['/admin/roles/create'],
            'activity' => ['/admin/activity'],
            'settings' => ['/admin/settings'],
            'notifications' => ['/admin/notifications'],
            'profile' => ['/profile'],
        ];
    }

    #[DataProvider('clientPages')]
    public function test_client_admin_can_open_page(string $uri): void
    {
        [, , $clientAdmin] = $this->setUpPlatform();

        $this->actingAs($clientAdmin)->get($uri)->assertOk();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function superPages(): array
    {
        return [
            'dashboard' => ['/admin'],
            'users' => ['/admin/users'],
            'roles' => ['/admin/roles'],
            'activity' => ['/admin/activity'],
            'settings' => ['/admin/settings'],
            'clients' => ['/admin/clients'],
            'new client' => ['/admin/clients/create'],
            'backups' => ['/admin/backups'],
            'notifications' => ['/admin/notifications'],
            'profile' => ['/profile'],
        ];
    }

    #[DataProvider('superPages')]
    public function test_super_admin_can_open_page_while_viewing_all_clients(string $uri): void
    {
        [$superAdmin] = $this->setUpPlatform();

        $this->actingAs($superAdmin)->get($uri)->assertOk();
    }

    #[DataProvider('clientPages')]
    public function test_super_admin_can_open_page_while_viewing_one_client(string $uri): void
    {
        [$superAdmin, $client] = $this->setUpPlatform();

        $this->actingAs($superAdmin)
            ->withSession([ResolveClientContext::SESSION_KEY => $client->id])
            ->get($uri)
            ->assertOk();
    }

    public function test_record_edit_pages_open(): void
    {
        [$superAdmin, $client, $clientAdmin] = $this->setUpPlatform();
        $role = Role::forClient($client->id)->where('name', 'manager')->first();

        $this->actingAs($clientAdmin)->get("/admin/users/{$clientAdmin->id}/edit")->assertOk();
        $this->actingAs($clientAdmin)->get("/admin/roles/{$role->id}/edit")->assertOk();
        $this->actingAs($superAdmin)->get("/admin/clients/{$client->id}/edit")->assertOk();
    }

    public function test_client_names_are_escaped_in_the_layout(): void
    {
        [$superAdmin, $client] = $this->setUpPlatform();

        $this->actingAs($superAdmin)
            ->withSession([ResolveClientContext::SESSION_KEY => $client->id])
            ->get('/admin')
            ->assertOk()
            ->assertSee('Acme &lt;b&gt;Bold&lt;/b&gt;', false)
            ->assertDontSee('Acme <b>Bold</b>', false);
    }

    public function test_switching_clients_from_a_record_page_returns_to_the_dashboard(): void
    {
        [$superAdmin, $client, $clientAdmin] = $this->setUpPlatform();
        $otherClient = Client::factory()->create();

        $this->actingAs($superAdmin)
            ->from("/admin/users/{$clientAdmin->id}/edit")
            ->post('/admin/clients/switch', ['client_id' => $otherClient->id])
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($superAdmin)
            ->from('/admin/users')
            ->post('/admin/clients/switch', ['client_id' => $client->id])
            ->assertRedirect('/admin/users');
    }
}
