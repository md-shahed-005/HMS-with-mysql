<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass']);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'client_id', 'email']]);
    }

    public function test_bad_login_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(422);
    }

    public function test_login_is_rejected_for_inactive_client(): void
    {
        $user = User::factory()->for(Client::factory()->inactive())->create(['password' => 'secret-pass']);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'secret-pass'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email' => 'Invalid credentials.']);
    }

    public function test_users_endpoint_requires_permission(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        Sanctum::actingAs(User::factory()->for($client)->withRole('user')->create());
        $this->getJson('/api/v1/users')->assertForbidden();

        Sanctum::actingAs(User::factory()->for($client)->withRole('admin')->create());
        $this->getJson('/api/v1/users')->assertOk()->assertJsonStructure(['data', 'links', 'meta']);
    }
}
