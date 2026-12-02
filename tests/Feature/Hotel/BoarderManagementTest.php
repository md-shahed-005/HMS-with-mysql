<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\IdType;
use Modules\Hotel\Models\Boarder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BoarderManagementTest extends TestCase
{
    use RefreshDatabase;

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    public function test_receptionist_adds_a_boarder_with_only_name_and_phone(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $response = $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim Uddin', 'phone' => '01712345678']);

        $boarder = Boarder::query()->withoutGlobalScopes()->where('phone', '01712345678')->firstOrFail();
        $response->assertRedirect(route('admin.hotel.boarders.show', $boarder));
        $this->assertSame($client->id, $boarder->client_id);
        $this->assertSame('BRD-00001', $boarder->code);
        $this->assertNull($boarder->id_type);
    }

    public function test_name_and_phone_are_the_only_required_fields(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), [])
            ->assertSessionHasErrors(['name', 'phone'])
            ->assertSessionDoesntHaveErrors(['email', 'id_type', 'id_number', 'gender', 'date_of_birth']);
    }

    public function test_boarder_codes_count_up_separately_for_each_client(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();

        $firstOfA = Boarder::factory()->for($clientA)->create();
        $secondOfA = Boarder::factory()->for($clientA)->create();
        $firstOfB = Boarder::factory()->for($clientB)->create();

        $this->assertSame('BRD-00001', $firstOfA->code);
        $this->assertSame('BRD-00002', $secondOfA->code);
        $this->assertSame('BRD-00001', $firstOfB->code);
    }

    #[TestWith(['+880 1712-345678'])]
    #[TestWith(['8801712345678'])]
    #[TestWith(['01712 345 678'])]
    public function test_phone_is_stored_in_local_form(string $typedPhone): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => $typedPhone])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('hotel_boarders', ['client_id' => $client->id, 'phone' => '01712345678']);
    }

    #[TestWith(['0171234567'])]
    #[TestWith(['01212345678'])]
    #[TestWith(['02912345678'])]
    public function test_phone_that_is_not_a_bangladeshi_mobile_is_rejected(string $phone): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => $phone])
            ->assertSessionHasErrors(['phone' => 'Enter an 11-digit Bangladeshi mobile number, e.g. 01712345678.']);
    }

    #[TestWith(['1234567890'])]
    #[TestWith(['1234567890123'])]
    #[TestWith(['12345678901234567'])]
    public function test_national_id_with_10_13_or_17_digits_is_accepted(string $number): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => '01712345678', 'id_type' => 'nid', 'id_number' => $number])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('hotel_boarders', ['client_id' => $client->id, 'id_number' => $number]);
    }

    #[TestWith(['12345678901'])]
    #[TestWith(['12345ABCDE'])]
    public function test_national_id_of_another_length_is_rejected(string $number): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => '01712345678', 'id_type' => 'nid', 'id_number' => $number])
            ->assertSessionHasErrors(['id_number' => 'A national ID number has 10, 13 or 17 digits.']);
    }

    public function test_passport_number_is_not_held_to_the_nid_format(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'John', 'phone' => '01712345678', 'id_type' => 'passport', 'id_number' => 'A01234567'])
            ->assertSessionHasNoErrors();
    }

    public function test_id_number_without_id_type_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => '01712345678', 'id_number' => '1234567890'])
            ->assertSessionHasErrors('id_type');
    }

    public function test_id_number_is_unique_within_the_client_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Boarder::factory()->for($client)->create(['id_type' => IdType::Nid, 'id_number' => '1234567890']);
        Boarder::factory()->create(['id_type' => IdType::Nid, 'id_number' => '9876543210']);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Copy', 'phone' => '01712345678', 'id_type' => 'nid', 'id_number' => '1234567890'])
            ->assertSessionHasErrors(['id_number' => 'Another boarder already has this ID number.']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Other', 'phone' => '01712345679', 'id_type' => 'nid', 'id_number' => '9876543210'])
            ->assertSessionHasNoErrors();
    }

    public function test_editing_a_boarder_keeps_their_own_id_number(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create(['id_type' => IdType::Nid, 'id_number' => '1234567890']);

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.boarders.update', $boarder), [
                'name' => 'Renamed', 'phone' => $boarder->phone, 'id_type' => 'nid', 'id_number' => '1234567890',
            ])
            ->assertRedirect(route('admin.hotel.boarders.show', $boarder));

        $this->assertSame('Renamed', $boarder->fresh()->name);
    }

    public function test_blacklisting_needs_a_reason(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->put(route('admin.hotel.boarders.update', $boarder), ['name' => $boarder->name, 'phone' => $boarder->phone, 'is_blacklisted' => '1'])
            ->assertSessionHasErrors(['blacklist_reason' => 'Give a reason for the blacklist.']);

        $this->actingAs($receptionist)
            ->put(route('admin.hotel.boarders.update', $boarder), ['name' => $boarder->name, 'phone' => $boarder->phone, 'is_blacklisted' => '1', 'blacklist_reason' => 'Damaged the room'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($boarder->fresh()->is_blacklisted);
    }

    public function test_clearing_the_blacklist_drops_the_reason(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->blacklisted()->create();

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.boarders.update', $boarder), ['name' => $boarder->name, 'phone' => $boarder->phone, 'blacklist_reason' => 'old reason'])
            ->assertSessionHasNoErrors();

        $boarder->refresh();
        $this->assertFalse($boarder->is_blacklisted);
        $this->assertNull($boarder->blacklist_reason);
    }

    public function test_search_finds_a_boarder_by_phone_typed_in_international_form(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Boarder::factory()->for($client)->create(['name' => 'Rahim Mia', 'phone' => '01812345678']);
        Boarder::factory()->for($client)->create(['name' => 'Someone Else', 'phone' => '01912345678']);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.boarders.index', ['q' => '+880 1812-345678']))
            ->assertOk()
            ->assertSee('Rahim Mia')
            ->assertDontSee('Someone Else');
    }

    public function test_list_filters_blacklisted_boarders_and_hides_other_clients(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Boarder::factory()->for($client)->blacklisted()->create(['name' => 'Bad Guest']);
        Boarder::factory()->for($client)->create(['name' => 'Good Guest']);
        Boarder::factory()->blacklisted()->create(['name' => 'Foreign Guest']);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.boarders.index', ['status' => 'blacklisted']))
            ->assertOk()
            ->assertSee('Bad Guest')
            ->assertDontSee('Good Guest')
            ->assertDontSee('Foreign Guest');
    }

    public function test_receptionist_deletes_a_boarder_softly(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $boarder = Boarder::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.boarders.destroy', $boarder))
            ->assertRedirect(route('admin.hotel.boarders.index'));

        $this->assertSoftDeleted($boarder);
    }

    public function test_user_without_boarder_permissions_is_forbidden(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client, 'user'))
            ->post(route('admin.hotel.boarders.store'), ['name' => 'Karim', 'phone' => '01712345678'])
            ->assertForbidden();

        $this->assertDatabaseMissing('hotel_boarders', ['phone' => '01712345678']);
    }

    public static function boarderEndpoints(): array
    {
        return [
            'profile' => ['get', 'admin.hotel.boarders.show'],
            'edit form' => ['get', 'admin.hotel.boarders.edit'],
            'update' => ['put', 'admin.hotel.boarders.update'],
            'delete' => ['delete', 'admin.hotel.boarders.destroy'],
        ];
    }

    #[DataProvider('boarderEndpoints')]
    public function test_boarder_of_another_client_is_not_found(string $method, string $routeName): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherBoarder = Boarder::factory()->create(['name' => 'Original Name']);

        $this->actingAs($this->userOf($client, 'admin'))
            ->{$method}(route($routeName, $otherBoarder->id), ['name' => 'Hijacked', 'phone' => '01712345678'])
            ->assertNotFound();

        $this->assertDatabaseHas('hotel_boarders', ['id' => $otherBoarder->id, 'name' => 'Original Name', 'deleted_at' => null]);
    }

    public function test_super_user_viewing_all_clients_cannot_add_boarders(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($superClient, 'super-admin'))
            ->get(route('admin.hotel.boarders.create'))
            ->assertRedirect(route('admin.hotel.boarders.index'))
            ->assertSessionHas('error');
    }
}
