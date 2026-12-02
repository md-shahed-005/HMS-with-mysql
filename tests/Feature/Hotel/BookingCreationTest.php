<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Room;
use Tests\TestCase;

class BookingCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'UTC')); // 14:00 in Dhaka, billing day 10 Dec
    }

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** @return array<string, mixed> */
    private function payload(Room $room, Boarder $boarder, array $overrides = []): array
    {
        return $overrides + [
            'check_in_date' => '2026-12-12',
            'check_out_date' => '2026-12-15',
            'room_ids' => [$room->id],
            'boarder_id' => $boarder->id,
            'source' => 'phone',
        ];
    }

    public function test_receptionist_reserves_a_room(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        HotelSetting::forClient($client)->update(['vat_enabled' => true, 'vat_percent' => 15]);
        $room = Room::factory()->for($client)->create(['daily_rate' => 2000]);
        $boarder = Boarder::factory()->for($client)->create();

        $response = $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, $boarder));

        $booking = Booking::query()->withoutGlobalScopes()->with('bookingRooms.occupants')->firstOrFail();
        $response->assertRedirect(route('admin.hotel.bookings.show', $booking));

        $this->assertSame('BK-2026-00001', $booking->booking_no);
        $this->assertSame(BookingStatus::Reserved, $booking->status);
        $this->assertSame('15.00', $booking->vat_percent);
        $this->assertSame('0.00', $booking->service_charge_percent);

        $span = $booking->bookingRooms->sole();
        $this->assertSame($room->id, $span->room_id);
        $this->assertSame('2000.00', $span->daily_rate);
        $this->assertSame('2026-12-15', $span->end_date->format('Y-m-d'));
        $this->assertSame($boarder->id, $span->occupants->sole()->boarder_id);
        $this->assertTrue($span->occupants->sole()->is_primary);
    }

    public function test_room_already_booked_for_those_dates_is_refused(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create(['room_number' => '204']);
        Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-13', 'check_out_date' => '2026-12-14']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create()))
            ->assertSessionHasErrors(['room_ids' => 'Room 204 is already booked for some of these dates.']);

        $this->assertSame(1, Booking::query()->withoutGlobalScopes()->count());
    }

    public function test_room_of_another_client_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $foreignRoom = Room::factory()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($foreignRoom, Boarder::factory()->for($client)->create()))
            ->assertSessionHasErrors('room_ids.0');

        $this->assertSame(0, Booking::query()->withoutGlobalScopes()->count());
    }

    public function test_room_under_maintenance_cannot_be_booked(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->maintenance()->create(['room_number' => '301']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create()))
            ->assertSessionHasErrors(['room_ids' => 'Room 301 cannot be booked right now (maintenance or inactive).']);
    }

    public function test_check_out_must_be_after_check_in(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create(), ['check_out_date' => '2026-12-12']))
            ->assertSessionHasErrors('check_out_date');
    }

    public function test_check_in_date_cannot_be_in_the_past(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create(), ['check_in_date' => '2026-12-09']))
            ->assertSessionHasErrors(['check_in_date' => 'The check-in date cannot be in the past.']);
    }

    public function test_open_stay_is_saved_without_a_check_out_date(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create(), ['check_out_date' => '']))
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->withoutGlobalScopes()->with('bookingRooms')->firstOrFail();
        $this->assertNull($booking->check_out_date);
        $this->assertNull($booking->bookingRooms->sole()->end_date);
    }

    public function test_walk_in_is_checked_in_at_once(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create(), [
                'check_in_date' => '2026-12-10', 'check_in_now' => '1',
            ]))
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame(BookingStatus::CheckedIn, $booking->status);
        $this->assertNotNull($booking->checked_in_at);
    }

    public function test_walk_in_must_start_today(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create(), ['check_in_now' => '1']))
            ->assertSessionHasErrors(['check_in_date' => 'A walk-in checks in today; set the check-in date to today.']);
    }

    public function test_new_boarder_can_be_added_with_name_and_phone(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), [
                'check_in_date' => '2026-12-12', 'room_ids' => [$room->id],
                'new_boarder_name' => 'Walk In Guest', 'new_boarder_phone' => '+8801712345678',
            ])
            ->assertSessionHasNoErrors();

        $boarder = Boarder::query()->withoutGlobalScopes()->where('name', 'Walk In Guest')->firstOrFail();
        $this->assertSame('01712345678', $boarder->phone);
        $this->assertSame($client->id, $boarder->client_id);
        $this->assertSame($boarder->id, Booking::query()->withoutGlobalScopes()->firstOrFail()->primary_boarder_id);
    }

    public function test_new_boarder_is_not_kept_when_the_room_is_taken(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();
        Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), [
                'check_in_date' => '2026-12-12', 'room_ids' => [$room->id],
                'new_boarder_name' => 'Unlucky Guest', 'new_boarder_phone' => '01712345678',
            ])
            ->assertSessionHasErrors('room_ids');

        $this->assertDatabaseMissing('hotel_boarders', ['name' => 'Unlucky Guest']);
    }

    public function test_booking_a_blacklisted_boarder_needs_confirmation(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();
        $boarder = Boarder::factory()->for($client)->blacklisted()->create(['name' => 'Risky Guest']);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, $boarder))
            ->assertSessionHasErrors(['acknowledge_blacklist' => 'Risky Guest is blacklisted (Left without paying). Tick the box to continue.']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, $boarder, ['acknowledge_blacklist' => '1']))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Booking::query()->withoutGlobalScopes()->count());
    }

    public function test_numbers_count_up_per_client(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $receptionist = $this->userOf($client);
        $boarder = Boarder::factory()->for($client)->create();

        foreach (['2026-12-12', '2026-12-20'] as $checkIn) {
            $room = Room::factory()->for($client)->create();
            $this->actingAs($receptionist)->post(route('admin.hotel.bookings.store'), $this->payload($room, $boarder, ['check_in_date' => $checkIn, 'check_out_date' => '']));
        }

        $this->assertSame(['BK-2026-00001', 'BK-2026-00002'], Booking::query()->withoutGlobalScopes()->orderBy('id')->pluck('booking_no')->all());
    }

    public function test_user_without_booking_permission_is_forbidden(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client, 'user'))
            ->post(route('admin.hotel.bookings.store'), $this->payload($room, Boarder::factory()->for($client)->create()))
            ->assertForbidden();

        $this->assertSame(0, Booking::query()->withoutGlobalScopes()->count());
    }

    public function test_create_page_lists_only_rooms_free_for_the_dates(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Room::factory()->for($client)->create(['room_number' => 'OPEN-7']);
        $taken = Room::factory()->for($client)->create(['room_number' => 'BUSY-7']);
        Booking::factory()->withRoom($taken)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.bookings.create', ['check_in_date' => '2026-12-13', 'check_out_date' => '2026-12-14']))
            ->assertOk()
            ->assertSee('OPEN-7')
            ->assertDontSee('BUSY-7');
    }

    public function test_super_user_viewing_all_clients_must_pick_a_client_first(): void
    {
        $superClient = Client::factory()->super()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($superClient, 'super-admin'))
            ->get(route('admin.hotel.bookings.create'))
            ->assertRedirect(route('admin.hotel.bookings.index'))
            ->assertSessionHas('error');
    }
}
