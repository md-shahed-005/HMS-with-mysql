<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\HotelSetting;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Models\Room;
use Tests\TestCase;

class PaymentTest extends TestCase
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

    /** Two nights at 1,500 = 3,000. */
    private function booking(Client $client, bool $checkedIn = true): Booking
    {
        $factory = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1500]));

        return ($checkedIn ? $factory->checkedIn() : $factory)->create(['check_in_date' => '2026-12-10', 'check_out_date' => '2026-12-12']);
    }

    private function payments(Booking $booking): Collection
    {
        return Payment::query()->withoutGlobalScopes()->where('booking_id', $booking->id)->orderBy('id')->get();
    }

    public function test_receptionist_takes_a_payment_with_a_receipt_number(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '1000', 'method' => 'cash'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Saved. Receipt RC-2026-00001.');

        $payment = $this->payments($booking)->sole();
        $this->assertSame(PaymentType::Payment, $payment->type);
        $this->assertSame('1000.00', $payment->amount);
        $this->assertSame($booking->primary_boarder_id, $payment->boarder_id);
    }

    public function test_methods_that_are_not_switched_on_are_refused(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $this->booking($client)), ['type' => 'payment', 'amount' => '1000', 'method' => 'bkash'])
            ->assertSessionHasErrors('method');
    }

    public function test_bkash_works_once_it_is_switched_on(): void
    {
        config(['hotel.payment_methods' => ['cash', 'bkash']]);
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '1000', 'method' => 'bkash', 'reference_no' => 'TRX123'])
            ->assertSessionHasNoErrors();

        $this->assertSame('TRX123', $this->payments($booking)->sole()->reference_no);
    }

    public function test_advance_is_only_taken_before_check_in(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $this->booking($client)), ['type' => 'advance', 'amount' => '500'])
            ->assertSessionHasErrors(['type' => 'An advance is taken before check-in; record a payment instead.']);
    }

    public function test_refund_is_limited_to_what_was_overpaid(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '3200']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'refund', 'amount' => '300'])
            ->assertSessionHasErrors(['amount' => 'At most 200.00 can be given back.']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'refund', 'amount' => '200'])
            ->assertSessionHasNoErrors();
    }

    public function test_cancelled_reservations_advance_can_be_refunded(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client, checkedIn: false);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'advance', 'amount' => '1000']);
        $this->actingAs($manager)->post(route('admin.hotel.bookings.cancel', $booking), ['cancel_reason' => 'Plans changed']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'refund', 'amount' => '1000'])
            ->assertSessionHasNoErrors();

        $this->assertSame([PaymentType::Advance, PaymentType::Refund], $this->payments($booking)->pluck('type')->all());
    }

    public function test_deposit_refund_cannot_exceed_the_deposit_held(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'deposit', 'amount' => '1000']);

        $this->actingAs($manager)
            ->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'deposit_refund', 'amount' => '1500'])
            ->assertSessionHasErrors(['amount' => 'Only 1000.00 of deposit is held.']);
    }

    public function test_receptionist_cannot_give_money_back(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.payments.store', $this->booking($client)), ['type' => 'refund', 'amount' => '10'])
            ->assertForbidden();
    }

    public function test_check_in_takes_the_deposit_and_an_advance(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client, checkedIn: false);

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.check-in', $booking), ['deposit' => '2000', 'advance' => '1000'])
            ->assertSessionHasNoErrors();

        $this->assertSame(BookingStatus::CheckedIn, $booking->fresh()->status);
        $this->assertSame(
            [['deposit', '2000.00'], ['payment', '1000.00']],
            $this->payments($booking)->map(fn (Payment $payment) => [$payment->type->value, $payment->amount])->all(),
        );
    }

    public function test_reservation_takes_an_advance(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $room = Room::factory()->for($client)->create();

        $this->actingAs($this->userOf($client))
            ->post(route('admin.hotel.bookings.store'), [
                'check_in_date' => '2026-12-15', 'check_out_date' => '2026-12-17', 'room_ids' => [$room->id],
                'boarder_id' => Boarder::factory()->for($client)->create()->id, 'advance' => '800',
            ])
            ->assertSessionHasNoErrors();

        $payment = Payment::query()->withoutGlobalScopes()->sole();
        $this->assertSame(PaymentType::Advance, $payment->type);
        $this->assertSame('800.00', $payment->amount);
    }

    public function test_whole_bill_discount_needs_permission_and_fits_the_bill(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);

        $this->actingAs($this->userOf($client))
            ->patch(route('admin.hotel.bookings.discount', $booking), ['discount' => '100'])
            ->assertForbidden();

        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)
            ->patch(route('admin.hotel.bookings.discount', $booking), ['discount' => '5000'])
            ->assertSessionHasErrors(['discount' => 'The discount cannot be more than the line total.']);

        $this->actingAs($manager)
            ->patch(route('admin.hotel.bookings.discount', $booking), ['discount' => '300'])
            ->assertSessionHasNoErrors();

        $this->assertSame('300.00', $booking->fresh()->discount);
    }

    public function test_receipt_prints_and_downloads(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        HotelSetting::forClient($client)->update(['invoice_footer' => 'Thank you for staying with us']);
        $booking = $this->booking($client);
        $receptionist = $this->userOf($client);
        $this->actingAs($receptionist)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '1000']);
        $payment = $this->payments($booking)->sole();

        $this->actingAs($receptionist)->get(route('admin.hotel.payments.receipt', $payment))
            ->assertOk()
            ->assertSee('RC-2026-00001')
            ->assertSee('1,000.00')
            ->assertSee('Thank you for staying with us');

        $this->actingAs($receptionist)->get(route('admin.hotel.payments.receipt-pdf', $payment))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_payments_list_totals_money_in_and_out_for_the_client_only(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $booking = $this->booking($client);
        $manager = $this->userOf($client, 'manager');
        $this->actingAs($manager)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'payment', 'amount' => '3500']);
        $this->actingAs($manager)->post(route('admin.hotel.bookings.payments.store', $booking), ['type' => 'refund', 'amount' => '500']);
        $otherClient = Client::factory()->withDefaultRoles()->create();
        $this->actingAs($this->userOf($otherClient, 'manager'))->post(route('admin.hotel.bookings.payments.store', $this->booking($otherClient)), ['type' => 'payment', 'amount' => '999']);

        $response = $this->actingAs($manager)->get(route('admin.hotel.payments.index'))->assertOk();

        $this->assertSame('3500.00', $response->viewData('moneyIn'));
        $this->assertSame('500.00', $response->viewData('moneyOut'));
    }

    public function test_receipt_of_another_client_is_not_found(): void
    {
        $client = Client::factory()->withDefaultRoles()->create();
        $otherClient = Client::factory()->withDefaultRoles()->create();
        $foreignBooking = $this->booking($otherClient);
        $this->actingAs($this->userOf($otherClient))->post(route('admin.hotel.bookings.payments.store', $foreignBooking), ['type' => 'payment', 'amount' => '100']);

        $this->actingAs($this->userOf($client))
            ->get(route('admin.hotel.payments.receipt', $this->payments($foreignBooking)->sole()))
            ->assertNotFound();
    }
}
