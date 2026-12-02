<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveClientContext;
use App\Models\Activity;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function clientWithRoles(): Client
    {
        return Client::factory()->withDefaultRoles()->create();
    }

    private function adminOf(Client $client): User
    {
        return User::factory()->for($client)->withRole('admin')->create();
    }

    private function superAdmin(): User
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        return User::factory()->for($superClient)->withRole('super-admin')->create();
    }

    public function test_user_list_only_shows_users_of_own_client(): void
    {
        $clientA = $this->clientWithRoles();
        $clientB = $this->clientWithRoles();
        User::factory()->for($clientA)->create(['name' => 'Alice Of A']);
        User::factory()->for($clientB)->create(['name' => 'Bob Of B']);

        $this->actingAs($this->adminOf($clientA))->get('/admin/users')
            ->assertOk()
            ->assertSee('Alice Of A')
            ->assertDontSee('Bob Of B');
    }

    public static function userEndpoints(): array
    {
        return [
            'edit form' => ['get', '/admin/users/%d/edit'],
            'update' => ['put', '/admin/users/%d'],
            'delete' => ['delete', '/admin/users/%d'],
        ];
    }

    #[DataProvider('userEndpoints')]
    public function test_user_of_another_client_is_not_found(string $method, string $uri): void
    {
        $clientA = $this->clientWithRoles();
        $otherUser = User::factory()->for($this->clientWithRoles())->create();

        $this->actingAs($this->adminOf($clientA))
            ->{$method}(sprintf($uri, $otherUser->id), ['name' => 'Hijacked'])
            ->assertNotFound();

        $this->assertDatabaseMissing('users', ['id' => $otherUser->id, 'name' => 'Hijacked']);
        $this->assertNotSoftDeleted($otherUser);
    }

    public function test_role_list_only_shows_roles_of_own_client(): void
    {
        $clientA = $this->clientWithRoles();
        $clientB = $this->clientWithRoles();
        Role::create(['name' => 'auditor-of-b', 'guard_name' => 'web', 'client_id' => $clientB->id]);

        $this->actingAs($this->adminOf($clientA))->get('/admin/roles')
            ->assertOk()
            ->assertDontSee('auditor-of-b');
    }

    public function test_role_of_another_client_is_not_found(): void
    {
        $clientA = $this->clientWithRoles();
        $roleOfB = Role::forClient($this->clientWithRoles()->id)->where('name', 'manager')->first();

        $admin = $this->adminOf($clientA);

        $this->actingAs($admin)->get("/admin/roles/{$roleOfB->id}/edit")->assertNotFound();
        $this->actingAs($admin)->delete("/admin/roles/{$roleOfB->id}")->assertNotFound();
        $this->assertModelExists($roleOfB);
    }

    public function test_cannot_assign_a_role_that_only_exists_in_another_client(): void
    {
        $clientA = $this->clientWithRoles();
        $clientB = $this->clientWithRoles();
        Role::create(['name' => 'auditor', 'guard_name' => 'web', 'client_id' => $clientB->id]);

        $this->actingAs($this->adminOf($clientA))->post('/admin/users', [
            'name' => 'New Person', 'email' => 'new@example.com', 'locale' => 'en', 'role' => 'auditor',
            'password' => 'password123', 'password_confirmation' => 'password123', 'is_active' => 1,
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'new@example.com']);
    }

    public function test_activity_log_only_shows_entries_of_own_client(): void
    {
        $clientA = $this->clientWithRoles();
        $clientB = $this->clientWithRoles();
        User::factory()->for($clientA)->create()->update(['name' => 'Renamed In A']);
        User::factory()->for($clientB)->create()->update(['name' => 'Renamed In B']);

        $response = $this->actingAs($this->adminOf($clientA))->get('/admin/activity')->assertOk();

        $visibleClientIds = $response->viewData('logs')->pluck('client_id')->unique()->values()->all();
        $this->assertSame([$clientA->id], $visibleClientIds);
    }

    public function test_session_tampering_does_not_widen_a_normal_users_view(): void
    {
        $clientA = $this->clientWithRoles();
        $clientB = $this->clientWithRoles();
        User::factory()->for($clientB)->create(['name' => 'Bob Of B']);

        $this->actingAs($this->adminOf($clientA))
            ->withSession([ResolveClientContext::SESSION_KEY => $clientB->id])
            ->get('/admin/users')
            ->assertOk()
            ->assertDontSee('Bob Of B');
    }

    public function test_normal_user_cannot_use_the_client_switcher(): void
    {
        $clientA = $this->clientWithRoles();

        $this->actingAs($this->adminOf($clientA))
            ->post('/admin/clients/switch', ['client_id' => $this->clientWithRoles()->id])
            ->assertForbidden();
    }

    public static function platformPages(): array
    {
        return [
            'client management' => ['/admin/clients'],
            'backups' => ['/admin/backups'],
        ];
    }

    #[DataProvider('platformPages')]
    public function test_client_admin_cannot_open_platform_pages(string $uri): void
    {
        $this->actingAs($this->adminOf($this->clientWithRoles()))->get($uri)->assertForbidden();
    }

    public function test_client_admin_cannot_grant_platform_permissions_to_a_role(): void
    {
        $this->actingAs($this->adminOf($this->clientWithRoles()))->post('/admin/roles', [
            'name' => 'sneaky',
            'permissions' => ['users.view', 'clients.manage'],
        ])->assertSessionHasErrors('permissions.1');

        $this->assertDatabaseMissing('roles', ['name' => 'sneaky']);
    }

    public function test_api_only_returns_users_of_own_client(): void
    {
        $clientA = $this->clientWithRoles();
        $otherUser = User::factory()->for($this->clientWithRoles())->create();

        Sanctum::actingAs($this->adminOf($clientA));

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonMissing(['id' => $otherUser->id]);
        $this->getJson("/api/v1/users/{$otherUser->id}")->assertNotFound();
    }

    public function test_super_admin_sees_users_of_every_client(): void
    {
        User::factory()->for($this->clientWithRoles())->create(['name' => 'Alice Of A']);
        User::factory()->for($this->clientWithRoles())->create(['name' => 'Bob Of B']);

        $this->actingAs($this->superAdmin())->get('/admin/users')
            ->assertOk()
            ->assertSee('Alice Of A')
            ->assertSee('Bob Of B');
    }

    public function test_super_admin_can_narrow_the_view_to_one_client(): void
    {
        $clientA = $this->clientWithRoles();
        User::factory()->for($clientA)->create(['name' => 'Alice Of A']);
        User::factory()->for($this->clientWithRoles())->create(['name' => 'Bob Of B']);
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)->post('/admin/clients/switch', ['client_id' => $clientA->id])
            ->assertSessionHas(ResolveClientContext::SESSION_KEY, $clientA->id);

        $this->actingAs($superAdmin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Alice Of A')
            ->assertDontSee('Bob Of B');
    }

    public function test_super_admin_must_pick_a_client_before_creating_a_user(): void
    {
        $this->clientWithRoles();

        $this->actingAs($this->superAdmin())->get('/admin/users/create')
            ->assertRedirect('/admin/users')
            ->assertSessionHas('error', __('admin.select_client_first'));
    }

    public function test_super_admin_creates_users_in_the_selected_client(): void
    {
        $clientA = $this->clientWithRoles();

        $this->actingAs($this->superAdmin())
            ->withSession([ResolveClientContext::SESSION_KEY => $clientA->id])
            ->post('/admin/users', [
                'name' => 'Placed In A', 'email' => 'placed@example.com', 'locale' => 'en', 'role' => 'manager',
                'password' => 'password123', 'password_confirmation' => 'password123', 'is_active' => 1,
            ])->assertRedirect('/admin/users');

        $created = User::where('email', 'placed@example.com')->first();
        $this->assertSame($clientA->id, $created->client_id);
        $this->assertSame(['manager'], $created->roles->pluck('name')->all());
        $this->assertSame($clientA->id, $created->roles->first()->client_id);
    }

    public function test_super_admin_edits_to_another_client_are_logged_under_that_client(): void
    {
        $clientA = $this->clientWithRoles();
        $target = User::factory()->for($clientA)->withRole('user')->create();

        $this->actingAs($this->superAdmin())->put("/admin/users/{$target->id}", [
            'name' => 'Renamed By Super', 'email' => $target->email, 'locale' => 'en', 'role' => 'manager', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $entry = Activity::query()->where('subject_id', $target->id)->where('log_name', 'user')->latest('id')->first();
        $this->assertSame($clientA->id, $entry->client_id);
        $this->assertTrue($target->fresh()->hasRole('manager'));
    }
}
