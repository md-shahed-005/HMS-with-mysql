<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\StockMovementType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Room;
use Tests\TestCase;

class BookingChargeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'UTC'));
    }

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    private function inHouseBooking(Client $client): Booking
    {
        return Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 2000]))->checkedIn()->create(['check_in_date' => '2026-12-09']);
    }

    private function chargeOf(Booking $booking): BookingCharge
    {
        return BookingCharge::query()->withoutGlobalScopes()->where('booking_id', $booking->id)->latest('id')->firstOrFail();
    }

    public function test_item_charge_copies_the_item_and_takes_it_out_of_stock(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $biryani = Item::factory()->for($client)->tracked(10)->create(['name' => 'Biryani', 'price' => 220]);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $biryani->id, 'quantity' => '2'])
            ->assertSessionHasNoErrors();

        $charge = $this->chargeOf($booking);
        $this->assertSame(ChargeType::Item, $charge->type);
        $this->assertSame('Biryani', $charge->description);
        $this->assertSame('220.00', $charge->unit_price);
        $this->assertSame('440.00', $charge->amount);

        $this->assertSame('8.00', $biryani->fresh()->stock_qty);
        $movement = $charge->movements()->sole();
        $this->assertSame(StockMovementType::Sale, $movement->type);
        $this->assertSame('-2.00', $movement->quantity);
    }

    public function test_later_price_change_does_not_rewrite_the_line(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $tea = Item::factory()->for($client)->create(['price' => 15]);

        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $tea->id, 'quantity' => '1']);
        $tea->update(['price' => 25]);

        $this->assertSame('15.00', $this->chargeOf($booking)->unit_price);
    }

    public function test_charge_needing_more_than_the_stock_is_refused(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->tracked(1)->create(['name' => 'Water']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $item->id, 'quantity' => '3'])
            ->assertSessionHasErrors(['quantity' => 'Not enough Water in stock (1 left).']);

        $this->assertSame(0, $booking->charges()->count());
        $this->assertSame('1.00', $item->fresh()->stock_qty);
    }

    public function test_manager_overrides_the_price_and_gives_a_discount(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->create(['price' => 100]);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $item->id, 'quantity' => '3', 'unit_price' => '90', 'discount' => '20'])
            ->assertSessionHasNoErrors();

        $charge = $this->chargeOf($booking);
        $this->assertSame('90.00', $charge->unit_price);
        $this->assertSame('20.00', $charge->discount);
        $this->assertSame('250.00', $charge->amount);
    }

    public function test_receptionist_price_and_discount_are_not_applied(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->create(['price' => 100]);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $item->id, 'quantity' => '1', 'unit_price' => '1', 'discount' => '50'])
            ->assertSessionHasNoErrors();

        $charge = $this->chargeOf($booking);
        $this->assertSame('100.00', $charge->unit_price);
        $this->assertSame('0.00', $charge->discount);
        $this->assertSame('100.00', $charge->amount);
    }

    public function test_discount_cannot_exceed_the_line_total(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->create(['price' => 100]);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $item->id, 'quantity' => '1', 'discount' => '150'])
            ->assertSessionHasErrors(['discount' => 'The discount cannot be more than the line total.']);
    }

    public function test_inactive_item_cannot_be_charged(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->inactive()->create(['name' => 'Old Menu']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $item->id, 'quantity' => '1'])
            ->assertSessionHasErrors(['item_id' => 'Old Menu is no longer available.']);
    }

    public function test_item_of_another_client_is_rejected(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => Item::factory()->create()->id, 'quantity' => '1'])
            ->assertSessionHasErrors('item_id');
    }

    public function test_charge_can_name_a_room_and_boarder_of_this_booking_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $otherBooking = $this->inHouseBooking($client);
        $item = Item::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.store', $booking), [
                'item_id' => $item->id, 'quantity' => '1',
                'booking_room_id' => $otherBooking->bookingRooms()->sole()->id,
                'boarder_id' => $otherBooking->primary_boarder_id,
            ])
            ->assertSessionHasErrors(['booking_room_id', 'boarder_id']);
    }

    public function test_charges_are_refused_on_a_cancelled_booking(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->cancelled()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1'])
            ->assertSessionHasErrors(['booking' => 'Not possible for a booking that is Cancelled.']);
    }

    public function test_early_check_in_is_a_manual_line_with_the_amount_staff_choose(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'early_check_in', 'description' => 'Early check-in 8am', 'unit_price' => '700', 'quantity' => '1'])
            ->assertSessionHasNoErrors();

        $charge = $this->chargeOf($booking);
        $this->assertSame(ChargeType::EarlyCheckIn, $charge->type);
        $this->assertNull($charge->item_id);
        $this->assertSame('700.00', $charge->amount);
    }

    public function test_booking_page_prefills_half_a_day_for_early_check_in(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.bookings.show', $booking))
            ->assertOk()
            ->assertSee('1,000.00');
    }

    // ---- returnable items -------------------------------------------------

    public function test_returnable_item_is_issued_and_comes_back_in_parts(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $sheet = Item::factory()->for($client)->returnable(10)->create(['price' => 0]);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $sheet->id, 'quantity' => '3']);
        $charge = $this->chargeOf($booking);
        $this->assertSame('7.00', $sheet->fresh()->stock_qty);
        $this->assertSame(StockMovementType::Issue, $charge->movements()->sole()->type);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.return', [$booking, $charge]), ['quantity' => '2'])
            ->assertSessionHasNoErrors();

        $this->assertSame('2.00', $charge->fresh()->returned_qty);
        $this->assertSame('9.00', $sheet->fresh()->stock_qty);
        $this->assertTrue($charge->fresh()->hasUnreturned());
    }

    public function test_more_cannot_come_back_than_went_out(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $pillow = Item::factory()->for($client)->returnable(10)->create();
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $pillow->id, 'quantity' => '2']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.return', [$booking, $this->chargeOf($booking)]), ['quantity' => '3'])
            ->assertSessionHasErrors(['quantity' => 'At most 2 can still come back.']);

        $this->assertSame('8.00', $pillow->fresh()->stock_qty);
    }

    public function test_consumable_cannot_be_returned(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $rice = Item::factory()->for($client)->tracked(10)->create();
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $rice->id, 'quantity' => '1']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.return', [$booking, $this->chargeOf($booking)]), ['quantity' => '1'])
            ->assertSessionHasErrors(['quantity' => 'This line has nothing to return.']);
    }

    // ---- voiding ------------------------------------------------------------

    public function test_voiding_keeps_the_line_and_puts_the_stock_back(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $rice = Item::factory()->for($client)->tracked(10)->create();
        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $rice->id, 'quantity' => '4']);
        $charge = $this->chargeOf($booking);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $charge]), ['void_reason' => 'Wrong room'])
            ->assertSessionHasNoErrors();

        $charge->refresh();
        $this->assertTrue($charge->isVoided());
        $this->assertSame('Wrong room', $charge->void_reason);
        $this->assertSame('10.00', $rice->fresh()->stock_qty);
        $this->assertSame(2, $charge->movements()->count());
    }

    public function test_voiding_a_returnable_line_only_returns_what_is_still_out(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $sheet = Item::factory()->for($client)->returnable(10)->create();
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.store', $booking), ['item_id' => $sheet->id, 'quantity' => '3']);
        $charge = $this->chargeOf($booking);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.return', [$booking, $charge]), ['quantity' => '1']);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $charge]), ['void_reason' => 'Not needed'])
            ->assertSessionHasNoErrors();

        $this->assertSame('10.00', $sheet->fresh()->stock_qty);
    }

    public function test_void_needs_a_reason(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1']);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $this->chargeOf($booking)]))
            ->assertSessionHasErrors('void_reason');
    }

    public function test_receptionist_cannot_void(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $this->chargeOf($booking)]), ['void_reason' => 'Oops'])
            ->assertForbidden();

        $this->assertFalse($this->chargeOf($booking)->isVoided());
    }

    public function test_a_line_cannot_be_voided_twice(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1']);
        $charge = $this->chargeOf($booking);
        $this->actingAs($manager)->post(route('admin.hotel.bookings.charges.void', [$booking, $charge]), ['void_reason' => 'First']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $charge]), ['void_reason' => 'Second'])
            ->assertSessionHasErrors(['void_reason' => 'This charge is already voided.']);

        $this->assertSame('First', $charge->fresh()->void_reason);
    }

    // ---- access ---------------------------------------------------------------

    public function test_user_without_charge_permission_is_forbidden(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);

        $this->actingAs($this->userOf($client, 'user'))
            ->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1'])
            ->assertForbidden();
    }

    public function test_charge_of_one_booking_cannot_be_voided_through_another(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouseBooking($client);
        $otherBooking = $this->inHouseBooking($client);
        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.charges.manual', $otherBooking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1']);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.charges.void', [$booking, $this->chargeOf($otherBooking)]), ['void_reason' => 'Hijack'])
            ->assertNotFound();
    }

    public function test_booking_of_another_client_cannot_be_charged(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $foreignBooking = $this->inHouseBooking(Client::factory()->withDefaultRoles()->create());

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.charges.manual', $foreignBooking), ['type' => 'other', 'description' => 'Snacks', 'unit_price' => '50', 'quantity' => '1'])
            ->assertNotFound();

        $this->assertSame(0, $foreignBooking->charges()->count());
    }
}
