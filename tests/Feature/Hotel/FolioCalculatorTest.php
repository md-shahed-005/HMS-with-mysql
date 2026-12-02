<?php

namespace Tests\Feature\Hotel;

use App\Models\Client;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Hotel\Enums\ChargeType;
use Modules\Hotel\Enums\PaymentMethod;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Models\Room;
use Modules\Hotel\Services\ChargeService;
use Modules\Hotel\Services\FolioCalculator;
use Tests\TestCase;

/**
 * The running bill maths (plan section 5.5).
 */
class FolioCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-10 08:00:00', 'UTC'));
    }

    /** Three nights at 1,000 plus a 500 charge = 3,500 before tax. */
    private function booking(array $attributes = []): Booking
    {
        $client = Client::factory()->create();
        $booking = Booking::factory()
            ->withRoom(Room::factory()->for($client)->create(['daily_rate' => 1000]))
            ->checkedIn()
            ->create(['check_in_date' => '2026-12-09', 'check_out_date' => '2026-12-12']);

        $booking->forceFill($attributes)->save();
        app(ChargeService::class)->addManual($booking, ['type' => ChargeType::Other, 'description' => 'Food', 'quantity' => '1', 'unit_price' => '500']);

        return $booking->fresh();
    }

    private function pay(Booking $booking, PaymentType $type, string $amount): void
    {
        $payment = new Payment;
        $payment->forceFill([
            'client_id' => $booking->client_id, 'receipt_no' => uniqid(), 'booking_id' => $booking->id,
            'type' => $type, 'method' => PaymentMethod::Cash, 'amount' => $amount, 'paid_at' => now(),
        ])->save();
    }

    public function test_rent_plus_charges_without_tax(): void
    {
        $folio = app(FolioCalculator::class)->calculate($this->booking());

        $this->assertSame('3000.00', $folio->roomTotal);
        $this->assertSame('500.00', $folio->chargesTotal);
        $this->assertSame('3500.00', $folio->total);
        $this->assertSame('3500.00', $folio->balance);
    }

    public function test_service_charge_and_vat_are_added_on_the_discounted_subtotal(): void
    {
        $booking = $this->booking(['discount' => 500, 'service_charge_percent' => 10, 'vat_percent' => 15]);

        $folio = app(FolioCalculator::class)->calculate($booking);

        $this->assertSame('3000.00', $folio->subtotal);
        $this->assertSame('300.00', $folio->serviceCharge);
        $this->assertSame('450.00', $folio->vat);
        $this->assertSame('3750.00', $folio->total);
    }

    public function test_vat_may_also_be_charged_on_the_service_charge(): void
    {
        $booking = $this->booking(['service_charge_percent' => 10, 'vat_percent' => 15, 'vat_on_service_charge' => true]);

        $folio = app(FolioCalculator::class)->calculate($booking);

        $this->assertSame('350.00', $folio->serviceCharge);
        $this->assertSame('577.50', $folio->vat); // 15% of 3,850
        $this->assertSame('4427.50', $folio->total);
    }

    public function test_voided_charges_are_left_out(): void
    {
        $booking = $this->booking();
        app(ChargeService::class)->void($booking->charges()->sole(), 'Wrong');

        $this->assertSame('3000.00', app(FolioCalculator::class)->calculate($booking->fresh())->total);
    }

    public function test_payments_deposit_and_refunds_add_up(): void
    {
        $booking = $this->booking();
        $this->pay($booking, PaymentType::Advance, '1000');
        $this->pay($booking, PaymentType::Payment, '500');
        $this->pay($booking, PaymentType::Deposit, '2000');
        $this->pay($booking, PaymentType::DepositAdjustment, '1500');
        $this->pay($booking, PaymentType::DepositRefund, '500');
        $this->pay($booking, PaymentType::Refund, '100');

        $folio = app(FolioCalculator::class)->calculate($booking->fresh());

        $this->assertSame('2900.00', $folio->paid);         // 1000 + 500 + 1500 − 100
        $this->assertSame('600.00', $folio->balance);       // 3500 − 2900
        $this->assertSame('0.00', $folio->depositHeld);     // 2000 − 1500 − 500
        $this->assertSame('2900.00', $folio->cashInHand);   // 1000 + 500 + 2000 − 100 − 500
    }

    public function test_open_stay_is_billed_up_to_today(): void
    {
        $client = Client::factory()->create();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 800]))
            ->openStay()->checkedIn()->create(['check_in_date' => '2026-12-05']);

        $this->assertSame('4000.00', app(FolioCalculator::class)->calculate($booking)->roomTotal); // 5 nights
    }

    public function test_cancelled_booking_has_no_room_rent(): void
    {
        $client = Client::factory()->create();
        $booking = Booking::factory()->withRoom(Room::factory()->for($client)->create(['daily_rate' => 800]))->cancelled()->create();
        $this->pay($booking, PaymentType::Advance, '500');

        $folio = app(FolioCalculator::class)->calculate($booking->fresh());

        $this->assertSame('0.00', $folio->roomTotal);
        $this->assertSame('-500.00', $folio->balance);
        $this->assertTrue($folio->isOverpaid());
    }
}
