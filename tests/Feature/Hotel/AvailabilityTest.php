<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\AvailabilityService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'UTC')); // 14:00 in Dhaka
    }

    private function date(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date);
    }

    /** A room reserved from the 12th to the 15th. */
    private function roomReservedTwelfthToFifteenth(): Room
    {
        $room = Room::factory()->create();
        Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);

        return $room;
    }

    public static function clashingSpans(): array
    {
        return [
            'same dates' => ['2026-12-12', '2026-12-15'],
            'starts before, ends inside' => ['2026-12-10', '2026-12-13'],
            'starts inside, ends after' => ['2026-12-14', '2026-12-20'],
            'covers it' => ['2026-12-11', '2026-12-16'],
            'open stay from before' => ['2026-12-11', null],
        ];
    }

    #[DataProvider('clashingSpans')]
    public function test_a_span_that_overlaps_a_reservation_is_not_free(string $start, ?string $end): void
    {
        $room = $this->roomReservedTwelfthToFifteenth();

        $this->assertFalse(app(AvailabilityService::class)->isFree($room, $this->date($start), $end ? $this->date($end) : null));
    }

    public static function freeSpans(): array
    {
        return [
            'ends on its check-in day' => ['2026-12-10', '2026-12-12'],
            'starts on its check-out day' => ['2026-12-15', '2026-12-18'],
            'open stay from its check-out day' => ['2026-12-15', null],
        ];
    }

    #[DataProvider('freeSpans')]
    public function test_back_to_back_spans_are_free(string $start, ?string $end): void
    {
        $room = $this->roomReservedTwelfthToFifteenth();

        $this->assertTrue(app(AvailabilityService::class)->isFree($room, $this->date($start), $end ? $this->date($end) : null));
    }

    public function test_an_open_stay_blocks_its_room_for_every_later_date(): void
    {
        $room = Room::factory()->create();
        Booking::factory()->withRoom($room)->openStay()->checkedIn()->create(['check_in_date' => '2026-12-01']);

        $this->assertFalse(app(AvailabilityService::class)->isFree($room, $this->date('2027-03-01'), $this->date('2027-03-02')));
    }

    public function test_a_cancelled_booking_does_not_hold_its_room(): void
    {
        $room = Room::factory()->create();
        Booking::factory()->withRoom($room)->cancelled()->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);

        $this->assertTrue(app(AvailabilityService::class)->isFree($room, $this->date('2026-12-12'), $this->date('2026-12-15')));
    }

    public function test_a_room_under_maintenance_is_never_free(): void
    {
        $room = Room::factory()->maintenance()->create();

        $this->assertFalse(app(AvailabilityService::class)->isFree($room, $this->date('2026-12-12'), $this->date('2026-12-15')));
    }

    public function test_availability_page_lists_only_free_active_rooms_of_the_client(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        Room::factory()->for($client)->create(['room_number' => 'FREE-1']);
        $taken = Room::factory()->for($client)->create(['room_number' => 'TAKEN-1']);
        Booking::factory()->withRoom($taken)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);
        Room::factory()->for($client)->maintenance()->create(['room_number' => 'REPAIR-1']);
        Room::factory()->create(['room_number' => 'FOREIGN-1']);

        $this->actingAs(User::factory()->for($client)->withRole('receptionist')->create())
            ->get(route('admin.hotel.availability', ['check_in_date' => '2026-12-13', 'check_out_date' => '2026-12-14']))
            ->assertOk()
            ->assertSee('FREE-1')
            ->assertDontSee('TAKEN-1')
            ->assertDontSee('REPAIR-1')
            ->assertDontSee('FOREIGN-1');
    }

    public function test_room_board_shows_who_holds_each_room(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $occupied = Room::factory()->for($client)->create();
        $booking = Booking::factory()->withRoom($occupied)->checkedIn()->create(['check_in_date' => '2026-12-09', 'check_out_date' => '2026-12-12']);
        Room::factory()->for($client)->create();

        $response = $this->actingAs(User::factory()->for($client)->withRole('receptionist')->create())
            ->get(route('admin.hotel.board'))
            ->assertOk()
            ->assertSee(route('admin.hotel.bookings.show', $booking))
            ->assertSee($booking->primaryBoarder->name);

        $this->assertSame(['free' => 1, 'occupied' => 1], $response->viewData('counts')->sortKeys()->all());
    }
}
