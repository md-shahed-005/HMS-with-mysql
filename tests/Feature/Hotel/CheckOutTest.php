<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\InvoiceType;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Invoice;
use Modules\Hotel\Models\Item;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\AvailabilityService;
use Modules\Hotel\Services\ChargeService;
use Modules\Hotel\Services\PaymentService;
use Tests\TestCase;

class CheckOutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-12 08:00:00', 'UTC')); // billing day 12 Dec
    }

    private function userOf(Client $client, string $role = 'receptionist'): User
    {
        return User::factory()->for($client)->withRole($role)->create();
    }

    /** In since the 9th at 1,000 a night (3 nights to today = 3,000), deposit 2,000 held. */
    private function inHouse(Client $client, string $deposit = '2000'): Booking
    {
        $booking = Booking::factory()
            ->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))
            ->checkedIn()
            ->create(['check_in_date' => '2026-12-09', 'check_out_date' => '2026-12-14']);

        if ((float) $deposit > 0) {
            app(PaymentService::class)->record($booking, PaymentType::Deposit, $deposit, PaymentMethod::Cash);
        }

        return $booking;
    }

    private function finalInvoice(Booking $booking): Invoice
    {
        return Invoice::query()->withoutGlobalScopes()->with('lines')->where('booking_id', $booking->id)->where('type', InvoiceType::Final)->sole();
    }

    public function test_check_out_page_shows_the_bill_up_to_today(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);

        $response = $this->actingAs($this->userOf($client))->get(route('admin.hotel.bookings.check-out', $booking))->assertOk();

        $this->assertSame('3000.00', $response->viewData('folio')->total);
        $this->assertSame('2000.00', $response->viewData('suggestedAdjustment'));
        $this->assertSame('0.00', $response->viewData('suggestedRefund'));
        $this->assertSame('1000.00', $response->viewData('dueAfterDeposit'));
    }

    public function test_guest_leaves_early_pays_the_rest_and_gets_a_final_bill(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $room = $booking->bookingRooms()->sole()->room;

        $response = $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000', 'deposit_refund' => '0', 'payment' => '1000']);

        $invoice = $this->finalInvoice($booking);
        $response->assertRedirect(route('admin.hotel.invoices.show', $invoice));

        $booking->refresh();
        $this->assertSame(BookingStatus::CheckedOut, $booking->status);
        $this->assertSame('2026-12-12', $booking->check_out_date->format('Y-m-d'));
        $this->assertSame('2026-12-12', $booking->bookingRooms()->sole()->end_date->format('Y-m-d'));
        $this->assertNotNull($booking->bookingRooms()->sole()->released_at);

        $this->assertSame('3000.00', $invoice->total);
        $this->assertSame('3000.00', $invoice->paid_to_date);
        $this->assertSame('0.00', $invoice->balance);
        $this->assertSame('0.00', $invoice->deposit_held);
        $this->assertSame('INV-2026-00001', $invoice->invoice_no);
        $this->assertSame(['room'], $invoice->lines->pluck('kind')->all());

        $this->assertTrue(app(AvailabilityService::class)->isFree($room, CarbonImmutable::parse('2026-12-12'), CarbonImmutable::parse('2026-12-14')));
    }

    public function test_unused_deposit_is_given_back(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client, deposit: '5000');

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '3000', 'deposit_refund' => '2000'])
            ->assertSessionHasNoErrors();

        $payments = Payment::query()->withoutGlobalScopes()->where('booking_id', $booking->id)->orderBy('id')->get();
        $this->assertSame(
            [['deposit', '5000.00'], ['deposit_adjustment', '3000.00'], ['deposit_refund', '2000.00']],
            $payments->map(fn (Payment $payment) => [$payment->type->value, $payment->amount])->all(),
        );
    }

    public function test_the_whole_deposit_must_be_settled(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '1000', 'deposit_refund' => '0', 'payment' => '2000'])
            ->assertSessionHasErrors(['deposit_refund' => 'Use or give back the whole deposit held (2000.00).']);

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
    }

    public function test_receptionist_cannot_leave_money_owed(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000'])
            ->assertSessionHasErrors(['payment' => '1000.00 is still owed. Take the cash to finish.']);

        $booking->refresh();
        $this->assertSame(BookingStatus::CheckedIn, $booking->status);
        $this->assertNull($booking->bookingRooms()->sole()->released_at);
        $this->assertSame(1, Payment::query()->withoutGlobalScopes()->where('booking_id', $booking->id)->count());
    }

    public function test_manager_may_check_out_with_money_owed(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000'])
            ->assertSessionHasNoErrors();

        $this->assertSame('1000.00', $this->finalInvoice($booking)->balance);
    }

    public function test_overpaid_guest_must_get_the_extra_back(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client, deposit: '0');
        app(PaymentService::class)->record($booking, PaymentType::Payment, '3500', PaymentMethod::Cash);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-out.store', $booking), [])
            ->assertSessionHasErrors(['refund' => 'The boarder has paid 500.00 too much. Give it back to finish.']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['refund' => '500'])
            ->assertSessionHasNoErrors();

        $this->assertSame('0.00', $this->finalInvoice($booking)->balance);
    }

    public function test_items_still_out_block_check_out_until_returned_or_marked_lost(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client, deposit: '0');
        $sheet = Item::factory()->for($client)->returnable(10)->create(['name' => 'Bed sheet', 'price' => 0]);
        $charge = app(ChargeService::class)->addItem($booking, $sheet, ['quantity' => '2']);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['payment' => '3000'])
            ->assertSessionHasErrors(['booking' => 'Some returnable items are still with the boarder. Mark them returned or lost first.']);

        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.charges.return', [$booking, $charge]), ['quantity' => '1']);
        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.lost', [$booking, $charge]), ['quantity' => '1', 'damage_amount' => '400'])
            ->assertSessionHasNoErrors();

        $damage = $booking->charges()->where('type', ChargeType::Damage)->sole();
        $this->assertSame('400.00', $damage->amount);
        $this->assertSame('1.00', $charge->fresh()->lost_qty);
        $this->assertSame('9.00', $sheet->fresh()->stock_qty);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['payment' => '3400'])
            ->assertSessionHasNoErrors();

        $this->assertSame('3400.00', $this->finalInvoice($booking)->total);
    }

    public function test_only_a_checked_in_booking_can_check_out(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create())->create(['check_in_date' => '2026-12-12']);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), [])
            ->assertSessionHasErrors(['booking' => 'Not possible for a booking that is Reserved.']);
    }

    public function test_checked_out_booking_takes_no_more_charges(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000', 'payment' => '1000']);

        $this->actingAs($receptionist)
            ->post(route('admin.hotel.bookings.charges.manual', $booking), ['type' => 'other', 'description' => 'Late snack', 'unit_price' => '50', 'quantity' => '1'])
            ->assertSessionHasErrors(['booking' => 'Not possible for a booking that is Checked out.']);
    }

    public function test_dues_left_at_check_out_can_be_paid_later(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '1000'])
            ->assertSessionHasNoErrors();
    }

    public function test_receptionist_without_checkout_permission_is_forbidden(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);

        $this->actingAs($this->userOf($client, 'user'))
            ->post(route('admin.hotel.bookings.check-out.store', $booking), ['deposit_adjustment' => '2000', 'payment' => '1000'])
            ->assertForbidden();
    }

    // ---- interim bills --------------------------------------------------------

    public function test_interim_bill_is_a_snapshot_that_later_charges_do_not_change(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $receptionist = $this->userOf($client);

        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.invoices.store', $booking))->assertRedirect();
        $interim = Invoice::query()->withoutGlobalScopes()->where('booking_id', $booking->id)->sole();
        app(ChargeService::class)->addManual($booking, ['type' => ChargeType::Other, 'description' => 'Dinner', 'quantity' => '1', 'unit_price' => '600']);

        $this->assertSame(InvoiceType::Interim, $interim->type);
        $this->assertSame('5000.00', $interim->fresh()->total); // planned stay 9–14 Dec
        $this->assertSame('2000.00', $interim->deposit_held);
        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);

        $this->actingAs($receptionist)->get(route('admin.hotel.invoices.show', $interim))->assertOk()->assertSee($interim->invoice_no)->assertDontSee('Dinner');
        $this->actingAs($receptionist)->get(route('admin.hotel.invoices.pdf', $interim))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_manager_voids_a_bill_with_a_reason(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->inHouse($client);
        $this->actingAs($this->userOf($client))->post(route('admin.hotel.bookings.invoices.store', $booking));
        $invoice = Invoice::query()->withoutGlobalScopes()->sole();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.invoices.void', $invoice), ['void_reason' => 'Printed by mistake'])
            ->assertForbidden();

        $this->actingAs($this->userOf($client, 'manager'))
            ->post(route('admin.hotel.invoices.void', $invoice), ['void_reason' => 'Printed by mistake'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($invoice->fresh()->isVoided());
    }

    public function test_bill_of_another_client_is_not_found(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherClient = Client::factory()->withDefaultRoles()->create();
        $foreign = $this->inHouse($otherClient);
        $this->actingAs($this->userOf($otherClient))->post(route('admin.hotel.bookings.invoices.store', $foreign));
        $invoice = Invoice::query()->withoutGlobalScopes()->sole();

        $this->actingAs($this->userOf($client, 'admin'))->get(route('admin.hotel.invoices.show', $invoice))->assertNotFound();
        $this->actingAs($this->userOf($client, 'admin'))->post(route('admin.hotel.invoices.void', $invoice), ['void_reason' => 'x'])->assertNotFound();
    }
}
