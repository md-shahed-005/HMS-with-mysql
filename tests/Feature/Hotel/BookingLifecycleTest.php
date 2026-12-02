<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingOccupant;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Room;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BookingLifecycleTest extends TestCase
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

    private function clientWithRoles(): Client
    {
        return Client::factory()->withDefaultRoles()->create();
    }

    // ---- check-in -------------------------------------------------------

    public function test_receptionist_checks_a_guest_in(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-10']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-in', $booking))
            ->assertSessionHasNoErrors();

        $booking->refresh();
        $this->assertSame(BookingStatus::CheckedIn, $booking->status);
        $this->assertSame('2026-12-10 08:00:00', $booking->checked_in_at->format('Y-m-d H:i:s'));
    }

    public function test_guest_may_check_in_the_morning_before_the_booking_starts(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-11', 'check_out_date' => '2026-12-13']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-in', $booking))
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
    }

    public function test_check_in_days_ahead_is_refused(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-20', 'check_out_date' => '2026-12-22']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-in', $booking))
            ->assertSessionHasErrors(['booking' => 'This booking starts on 20 Dec 2026; it is too early to check in.']);

        $this->assertSame(BookingStatus::Reserved, $booking->fresh()->status);
    }

    public function test_check_in_needs_someone_in_a_room(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create();
        $booking->occupants()->delete();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-in', $booking))
            ->assertSessionHasErrors(['booking' => 'Put at least one boarder in a room before check-in.']);
    }

    public function test_check_in_with_a_blacklisted_occupant_needs_confirmation(): void
    {
        $client = $this->clientWithRoles();
        $boarder = Boarder::factory()->for($client)->blacklisted()->create(['name' => 'Risky Guest']);
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['primary_boarder_id' => $boarder->id]);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-in', $booking))
            ->assertSessionHasErrors(['acknowledge_blacklist' => 'Blacklisted boarders in this booking: Risky Guest. Tick the box to check in anyway.']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-in', $booking), ['acknowledge_blacklist' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
    }

    // ---- cancel / no-show ----------------------------------------------

    public function test_cancelling_needs_a_reason_and_frees_the_room(): void
    {
        $client = $this->clientWithRoles();
        $room = Room::factory()->for($client)->create();
        $booking = Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.cancel', $booking))
            ->assertSessionHasErrors('cancel_reason');

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.cancel', $booking), ['cancel_reason' => 'Guest changed plans'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Cancelled, $booking->fresh()->status);
        $this->assertSame('Guest changed plans', $booking->fresh()->cancel_reason);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.store'), [
                'check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15', 'room_ids' => [$room->id],
                'boarder_id' => Boarder::factory()->for($client)->create()->id,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_checked_in_booking_cannot_be_cancelled(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.cancel', $booking), ['cancel_reason' => 'Oops'])
            ->assertSessionHasErrors(['booking' => 'Not possible for a booking that is Checked in.']);

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
    }

    public function test_no_show_only_once_the_check_in_date_has_come(): void
    {
        $client = $this->clientWithRoles();
        $future = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-14']);
        $due = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-10']);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.no-show', $future))
            ->assertSessionHasErrors('booking');

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.no-show', $due))
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::Reserved, $future->fresh()->status);
        $this->assertSame(BookingStatus::NoShow, $due->fresh()->status);
    }

    // ---- rooms ----------------------------------------------------------

    public function test_another_free_room_is_added_to_the_booking(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);
        $secondRoom = Room::factory()->for($client)->create(['daily_rate' => 900]);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.store', $booking), ['room_id' => $secondRoom->id, 'start_date' => '2026-12-12'])
            ->assertSessionHasNoErrors();

        $span = $booking->bookingRooms()->where('room_id', $secondRoom->id)->sole();
        $this->assertSame('900.00', $span->daily_rate);
        $this->assertSame('2026-12-15', $span->end_date->format('Y-m-d'));
    }

    public function test_adding_a_room_that_is_taken_is_refused(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);
        $busyRoom = Room::factory()->for($client)->create(['room_number' => '502']);
        Booking::factory()->withRoom($busyRoom)->create(['check_in_date' => '2026-12-14', 'check_out_date' => '2026-12-16']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.store', $booking), ['room_id' => $busyRoom->id, 'start_date' => '2026-12-12'])
            ->assertSessionHasErrors(['room_ids' => 'Room 502 is already booked for some of these dates.']);
    }

    public function test_transfer_before_check_in_simply_changes_the_room(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15']);
        $span = $booking->bookingRooms()->sole();
        $newRoom = Room::factory()->for($client)->create(['daily_rate' => 3000]);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.transfer', [$booking, $span]), ['room_id' => $newRoom->id])
            ->assertSessionHasNoErrors();

        $span->refresh();
        $this->assertSame(1, $booking->bookingRooms()->count());
        $this->assertSame($newRoom->id, $span->room_id);
        $this->assertSame('3000.00', $span->daily_rate);
    }

    public function test_transfer_during_a_stay_splits_the_room_rent_and_moves_the_occupants(): void
    {
        $client = $this->clientWithRoles();
        $oldRoom = Room::factory()->for($client)->create(['daily_rate' => 1000, 'capacity' => 2]);
        $booking = Booking::factory()->withRoom($oldRoom)->checkedIn()->create(['check_in_date' => '2026-12-07', 'check_out_date' => '2026-12-14']);
        $oldSpan = $booking->bookingRooms()->sole();
        $newRoom = Room::factory()->for($client)->create(['daily_rate' => 2500, 'capacity' => 2]);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.transfer', [$booking, $oldSpan]), ['room_id' => $newRoom->id])
            ->assertSessionHasNoErrors();

        $oldSpan->refresh();
        $this->assertSame('2026-12-10', $oldSpan->end_date->format('Y-m-d'));
        $this->assertNotNull($oldSpan->released_at);

        $newSpan = $booking->bookingRooms()->where('room_id', $newRoom->id)->sole();
        $this->assertSame('2026-12-10', $newSpan->start_date->format('Y-m-d'));
        $this->assertSame('2026-12-14', $newSpan->end_date->format('Y-m-d'));
        $this->assertSame('2500.00', $newSpan->daily_rate);

        $this->assertSame($booking->primary_boarder_id, $newSpan->activeOccupants()->sole()->boarder_id);
        $this->assertSame(0, $oldSpan->activeOccupants()->count());
    }

    public function test_transfer_to_a_taken_room_is_refused(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create(['check_in_date' => '2026-12-08', 'check_out_date' => '2026-12-14']);
        $busyRoom = Room::factory()->for($client)->create();
        Booking::factory()->withRoom($busyRoom)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-13']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.transfer', [$booking, $booking->bookingRooms()->sole()]), ['room_id' => $busyRoom->id])
            ->assertSessionHasErrors('room_ids');

        $this->assertSame(1, $booking->bookingRooms()->count());
    }

    public function test_transfer_to_a_smaller_room_than_the_party_is_refused(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['capacity' => 3]))->create(['check_in_date' => '2026-12-12']);
        $span = $booking->bookingRooms()->sole();
        $this->addOccupantDirectly($span, Boarder::factory()->for($client)->create());
        $single = Room::factory()->for($client)->create(['capacity' => 1, 'room_number' => '101']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.transfer', [$booking, $span]), ['room_id' => $single->id])
            ->assertSessionHasErrors(['boarder_id' => 'Room 101 holds at most 1 guests.']);
    }

    public function test_last_room_of_a_booking_cannot_be_removed(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12']);

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.bookings.rooms.destroy', [$booking, $booking->bookingRooms()->sole()]))
            ->assertSessionHasErrors(['booking' => 'A booking keeps at least one room.']);

        $this->assertSame(1, $booking->bookingRooms()->count());
    }

    // ---- occupants ------------------------------------------------------

    public function test_boarder_is_added_to_a_room_with_space(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['capacity' => 2]))->create(['check_in_date' => '2026-12-12']);
        $span = $booking->bookingRooms()->sole();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.occupants.store', $booking), [
                'booking_room_id' => $span->id, 'new_boarder_name' => 'Room Mate', 'new_boarder_phone' => '01812345678',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Room Mate'], $span->activeOccupants()->where('is_primary', false)->with('boarder')->get()->pluck('boarder.name')->all());
    }

    public function test_room_cannot_take_more_boarders_than_its_capacity(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['capacity' => 1, 'room_number' => '110']))->create(['check_in_date' => '2026-12-12']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.occupants.store', $booking), [
                'booking_room_id' => $booking->bookingRooms()->sole()->id, 'boarder_id' => Boarder::factory()->for($client)->create()->id,
            ])
            ->assertSessionHasErrors(['boarder_id' => 'Room 110 holds at most 1 guests.']);
    }

    public function test_same_boarder_cannot_be_in_a_room_twice(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['capacity' => 3]))->create(['check_in_date' => '2026-12-12']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.occupants.store', $booking), [
                'booking_room_id' => $booking->bookingRooms()->sole()->id, 'boarder_id' => $booking->primary_boarder_id,
            ])
            ->assertSessionHasErrors(['boarder_id' => 'This boarder is already in the room.']);
    }

    public function test_last_boarder_of_a_checked_in_booking_cannot_be_removed(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create();
        $occupant = $booking->occupants()->sole();

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.bookings.occupants.destroy', [$booking, $occupant]))
            ->assertSessionHasErrors(['occupant' => 'A checked-in booking keeps at least one boarder.']);

        $this->assertNull($occupant->fresh()->end_date);
    }

    public function test_boarder_leaving_during_a_stay_keeps_their_history(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['capacity' => 2]))->checkedIn()->create(['check_in_date' => '2026-12-08']);
        $roomMate = $this->addOccupantDirectly($booking->bookingRooms()->sole(), Boarder::factory()->for($client)->create());

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.bookings.occupants.destroy', [$booking, $roomMate]))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-10', $roomMate->fresh()->end_date->format('Y-m-d'));
    }

    // ---- dates ----------------------------------------------------------

    public function test_open_stay_blocks_a_later_reservation_until_its_check_out_date_is_set(): void
    {
        $client = $this->clientWithRoles();
        $room = Room::factory()->for($client)->create();
        $openStay = Booking::factory()->withRoom($room)->openStay()->checkedIn()->create(['check_in_date' => '2026-12-05']);
        $receptionist = $this->userOf($client);
        $laterGuest = ['check_in_date' => '2026-12-20', 'check_out_date' => '2026-12-22', 'room_ids' => [$room->id], 'boarder_id' => Boarder::factory()->for($client)->create()->id];

        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.store'), $laterGuest)->assertSessionHasErrors('room_ids');

        $this->actingAs($receptionist)
            ->put(route('admin.hotel.bookings.update', $openStay), ['check_in_date' => '2026-12-05', 'check_out_date' => '2026-12-18'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-12-18', $openStay->bookingRooms()->sole()->end_date->format('Y-m-d'));
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.store'), $laterGuest)->assertSessionHasNoErrors();
    }

    public function test_extending_a_stay_into_another_booking_is_refused(): void
    {
        $client = $this->clientWithRoles();
        $room = Room::factory()->for($client)->create(['room_number' => '220']);
        $booking = Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-14']);
        Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-14', 'check_out_date' => '2026-12-16']);

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.bookings.update', $booking), ['check_in_date' => '2026-12-12', 'check_out_date' => '2026-12-15'])
            ->assertSessionHasErrors(['check_out_date' => 'Room 220 is already booked for some of these dates.']);

        $this->assertSame('2026-12-14', $booking->fresh()->check_out_date->format('Y-m-d'));
    }

    public function test_check_in_date_is_fixed_after_check_in(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create(['check_in_date' => '2026-12-09']);

        $this->actingAs($this->userOf($client))
            ->put(route('admin.hotel.bookings.update', $booking), ['check_in_date' => '2026-12-08', 'check_out_date' => '2026-12-12'])
            ->assertSessionHasErrors(['check_in_date' => 'The check-in date cannot change after check-in.']);
    }

    // ---- rent override ---------------------------------------------------

    public function test_manager_overrides_the_rent_of_a_room(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create();
        $span = $booking->bookingRooms()->sole();

        $this->actingAs($this->userOf($client, 'manager'))
            ->patch(route('admin.hotel.bookings.rooms.rate', [$booking, $span]), ['daily_rate' => '1200', 'billed_days_override' => '1'])
            ->assertSessionHasNoErrors();

        $span->refresh();
        $this->assertSame('1200.00', $span->daily_rate);
        $this->assertSame(1, $span->billed_days_override);
    }

    public function test_receptionist_cannot_override_the_rent(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create();

        $this->actingAs($this->userOf($client))
            ->patch(route('admin.hotel.bookings.rooms.rate', [$booking, $booking->bookingRooms()->sole()]), ['daily_rate' => '1'])
            ->assertForbidden();
    }

    // ---- guards on deleting --------------------------------------------

    public function test_room_with_a_future_booking_cannot_be_deleted(): void
    {
        $client = $this->clientWithRoles();
        $room = Room::factory()->for($client)->create();
        Booking::factory()->withRoom($room)->create(['check_in_date' => '2026-12-20', 'check_out_date' => '2026-12-22']);

        $this->actingAs($this->userOf($client, 'admin'))
            ->delete(route('admin.hotel.rooms.destroy', $room))
            ->assertSessionHas('error', 'This room has current or future bookings. Set it to inactive instead.');

        $this->assertNotSoftDeleted($room);
    }

    public function test_boarder_staying_in_the_house_cannot_be_deleted(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->checkedIn()->create();

        $this->actingAs($this->userOf($client))
            ->delete(route('admin.hotel.boarders.destroy', $booking->primary_boarder_id))
            ->assertSessionHas('error', 'This boarder has a current or future booking and cannot be deleted.');

        $this->assertNotSoftDeleted($booking->primaryBoarder);
    }

    // ---- isolation -------------------------------------------------------

    public static function bookingEndpoints(): array
    {
        return [
            'page' => ['get', 'admin.hotel.bookings.show'],
            'edit' => ['get', 'admin.hotel.bookings.edit'],
            'check-in' => ['post', 'admin.hotel.bookings.check-in'],
            'cancel' => ['post', 'admin.hotel.bookings.cancel'],
        ];
    }

    #[DataProvider('bookingEndpoints')]
    public function test_booking_of_another_client_is_not_found(string $method, string $routeName): void
    {
        $client = $this->clientWithRoles();
        $foreignBooking = Booking::factory()->withRoom(Room::factory()->create())->create(['check_in_date' => '2026-12-10']);

        $this->actingAs($this->userOf($client, 'admin'))
            ->{$method}(route($routeName, $foreignBooking), ['cancel_reason' => 'Hijack'])
            ->assertNotFound();

        $this->assertSame(BookingStatus::Reserved, $foreignBooking->fresh()->status);
    }

    public function test_room_of_one_booking_cannot_be_changed_through_another(): void
    {
        $client = $this->clientWithRoles();
        $mine = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12']);
        $other = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12']);
        $targetRoom = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.rooms.transfer', [$mine, $other->bookingRooms()->sole()]), ['room_id' => $targetRoom->id])
            ->assertNotFound();
    }

    public function test_booking_page_shows_rooms_occupants_and_rent(): void
    {
        $client = $this->clientWithRoles();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['room_number' => '777', 'daily_rate' => 1500]))
            ->checkedIn()->create(['check_in_date' => '2026-12-08', 'check_out_date' => '2026-12-11']);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.bookings.show', $booking))
            ->assertOk()
            ->assertSee('777')
            ->assertSee($booking->primaryBoarder->name)
            ->assertSee('4,500.00');
    }

    private function addOccupantDirectly(BookingRoom $span, Boarder $boarder): BookingOccupant
    {
        $occupant = new BookingOccupant(['boarder_id' => $boarder->id, 'start_date' => $span->start_date]);
        $occupant->client_id = $span->client_id;
        $occupant->booking_id = $span->booking_id;
        $occupant->booking_room_id = $span->id;
        $occupant->save();

        return $occupant;
    }
}
