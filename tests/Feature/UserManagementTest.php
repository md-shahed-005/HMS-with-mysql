<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role, ?Client $client = null): User
    {
        $client ??= Client::factory()->withDefaultRoles()->create();

        return User::factory()->for($client)->withRole($role)->create();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_plain_user_cannot_view_user_list(): void
    {
        $this->actingAs($this->userWithRole('user'))->get('/admin/users')->assertForbidden();
    }

    public function test_admin_can_view_list_search_and_filter(): void
    {
        $admin = $this->userWithRole('admin');
        User::factory()->for($admin->client)->create(['name' => 'Findable Person']);

        $this->actingAs($admin)->get('/admin/users?q=Findable')
            ->assertOk()->assertSee('Findable Person');
    }

    public function test_admin_can_create_user_with_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'New Person', 'email' => 'new@example.com', 'locale' => 'en', 'role' => 'manager',
            'password' => 'password123', 'password_confirmation' => 'password123', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $created = User::where('email', 'new@example.com')->first();
        $this->assertTrue($created->client->is($admin->client));
        $this->assertTrue($created->hasRole('manager'));
    }

    public function test_manager_cannot_delete_users(): void
    {
        $manager = $this->userWithRole('manager');
        $target = User::factory()->for($manager->client)->create();

        $this->actingAs($manager)->delete("/admin/users/{$target->id}")->assertForbidden();
    }

    public function test_changes_are_audited(): void
    {
        $admin = $this->userWithRole('admin');
        $target = User::factory()->for($admin->client)->create(['name' => 'Before']);

        $this->actingAs($admin);
        $target->update(['name' => 'After']);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => $target->id, 'log_name' => 'user', 'client_id' => $admin->client_id,
        ]);
    }

    public function test_inactive_user_is_logged_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertRedirect('/login');
    }

    public function test_user_of_inactive_client_is_logged_out(): void
    {
        $user = User::factory()->for(Client::factory()->inactive())->create();

        $this->actingAs($user)->get('/admin')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Your organization account is disabled.']);
        $this->assertGuest();
    }

    public function test_excel_export_is_downloadable(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get('/admin/users/export/xlsx')->assertOk();
    }
}
