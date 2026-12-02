<?php

namespace Tests\Feature;

use App\Http\Middleware\ResolveClientContext;
use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientBrandingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function brandingPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Acme Corporation',
            'timezone' => 'Asia/Dhaka',
            'primary_color' => '#0f766e',
        ], $overrides);
    }

    public function test_client_admin_changes_own_color_and_logo(): void
    {
        Storage::fake('public');
        $client = Client::factory()->withDefaultRoles()->create();
        $admin = User::factory()->for($client)->withRole('admin')->create();

        $this->actingAs($admin)->put('/admin/settings', $this->brandingPayload([
            'logo' => UploadedFile::fake()->image('logo.png', 240, 60),
        ]))->assertRedirect();

        $client->refresh();
        $this->assertSame('#0f766e', $client->primary_color);
        $this->assertNotNull($client->logo);
        Storage::disk('public')->assertExists($client->logo);
    }

    public function test_primary_color_must_be_a_hex_color(): void
    {
        $client = Client::factory()->withDefaultRoles()->create(['primary_color' => '#4f46e5']);
        $admin = User::factory()->for($client)->withRole('admin')->create();

        $this->actingAs($admin)
            ->put('/admin/settings', $this->brandingPayload(['primary_color' => 'red; } body { display:none']))
            ->assertSessionHasErrors(['primary_color' => 'The primary color must be a hex color like #4f46e5.']);

        $this->assertSame('#4f46e5', $client->fresh()->primary_color);
    }

    public function test_pages_use_the_clients_primary_color(): void
    {
        $client = Client::factory()->withDefaultRoles()->create(['primary_color' => '#0f766e']);
        $admin = User::factory()->for($client)->withRole('admin')->create();

        $this->actingAs($admin)->get('/admin')
            ->assertOk()
            ->assertSee('--brand-600: 15 118 110;', false);
    }

    public function test_user_without_settings_permission_cannot_change_branding(): void
    {
        $client = Client::factory()->withDefaultRoles()->create(['primary_color' => '#4f46e5']);
        $manager = User::factory()->for($client)->withRole('manager')->create();

        $this->actingAs($manager)->put('/admin/settings', $this->brandingPayload())->assertForbidden();

        $this->assertSame('#4f46e5', $client->fresh()->primary_color);
    }

    public function test_super_admin_edits_branding_of_the_selected_client(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create(['primary_color' => '#4f46e5']);
        $superAdmin = User::factory()->for($superClient)->withRole('super-admin')->create();
        $client = Client::factory()->create();

        $this->actingAs($superAdmin)
            ->withSession([ResolveClientContext::SESSION_KEY => $client->id])
            ->put('/admin/settings', $this->brandingPayload(['primary_color' => '#c2410c']))
            ->assertRedirect();

        $this->assertSame('#c2410c', $client->fresh()->primary_color);
        $this->assertSame('#4f46e5', $superClient->fresh()->primary_color);
    }
}
