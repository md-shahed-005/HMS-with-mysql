<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Models\HotelSetting;
use Tests\TestCase;

class HotelSettingTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'admin'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** @return array<string, mixed> */
    private function validPayload(array $overrides = []): array
    {
        return $overrides + [
            'day_change_time' => '11:00',
            'currency_symbol' => 'Tk',
            'vat_enabled' => '1',
            'vat_percent' => '7.5',
            'service_charge_percent' => '10',
            'default_security_deposit' => '2000',
            'invoice_footer' => 'Thank you for staying with us.',
        ];
    }

    public function test_edit_page_shows_defaults_for_a_client_without_settings(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.settings.edit'))
            ->assertOk()
            ->assertSee('12:00');

        $this->assertDatabaseHas('hotel_settings', ['client_id' => $client->id]);
    }

    public function test_admin_updates_the_settings_of_their_own_client(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherClient = Client::factory()->create();
        HotelSetting::forClient($otherClient);

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.settings.update'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('hotel_settings', [
            'client_id' => $client->id,
            'day_change_time' => '11:00:00',
            'currency_symbol' => 'Tk',
            'vat_enabled' => true,
            'vat_percent' => 7.5,
            'service_charge_enabled' => false,
            'default_security_deposit' => 2000,
        ]);
        $this->assertDatabaseHas('hotel_settings', ['client_id' => $otherClient->id, 'currency_symbol' => '৳']);
    }

    public function test_percentages_above_100_are_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.settings.update'), $this->validPayload(['vat_percent' => '150']))
            ->assertSessionHasErrors(['vat_percent' => 'The vat percent field must not be greater than 100.']);
    }

    public function test_manager_without_settings_permission_is_forbidden(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client, 'manager'))
            ->put(route('admin.hotel.settings.update'), $this->validPayload())
            ->assertForbidden();
    }

    public function test_super_user_viewing_all_clients_must_pick_a_client_first(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($superClient, 'super-admin'))
            ->get(route('admin.hotel.settings.edit'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }
}
