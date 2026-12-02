<?php

namespace Modules\Hotel\Services;

use Carbon\CarbonImmutable;
use Modules\Hotel\Enums\BookingStatus;
use Modules\Hotel\Enums\PaymentType;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Models\BookingCharge;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\Payment;
use Modules\Hotel\Support\Folio;
use Modules\Hotel\Support\Money;

/**
 * Works out a booking's running bill from its room spans, charges and
 * payments. Nothing is stored here; bills (invoices) copy the result.
 *
 * Rooms of a cancelled or no-show booking are not billed.
 */
class FolioCalculator
{
    public function __construct(private StayCalculator $stay) {}

    /**
     * @param  CarbonImmutable|null  $checkOutDate  Bill open room spans as if they end on this date (check-out preview)
     */
    public function calculate(Booking $booking, ?CarbonImmutable $checkOutDate = null): Folio
    {
        $booking->loadMissing(['bookingRooms.room', 'charges', 'payments']);
        $today = $this->stay->today($booking->client_id);

        $lines = [];
        $roomTotal = '0.00';

        if (! in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::NoShow], true)) {
            foreach ($booking->bookingRooms as $span) {
                $days = $this->billedDays($span, $today, $checkOutDate);
                $amount = Money::multiply((string) $days, $span->daily_rate);
                $roomTotal = Money::add($roomTotal, $amount);

                $lines[] = [
                    'kind' => 'room',
                    'description' => $this->roomLineDescription($span, $checkOutDate),
                    'quantity' => (string) $days,
                    'unit_price' => $span->daily_rate,
                    'discount' => '0.00',
                    'amount' => $amount,
                ];
            }
        }

        $chargesTotal = '0.00';

        foreach ($booking->charges->reject(fn (BookingCharge $charge) => $charge->isVoided()) as $charge) {
            $chargesTotal = Money::add($chargesTotal, $charge->amount);

            $lines[] = [
                'kind' => 'charge',
                'description' => $charge->description,
                'quantity' => $charge->quantity,
                'unit_price' => $charge->unit_price,
                'discount' => $charge->discount,
                'amount' => $charge->amount,
            ];
        }

        $discount = $booking->discount;
        $subtotal = Money::subtract(Money::add($roomTotal, $chargesTotal), $discount);
        $serviceCharge = $this->percentOf($subtotal, $booking->service_charge_percent);
        $vatBase = $booking->vat_on_service_charge ? Money::add($subtotal, $serviceCharge) : $subtotal;
        $vat = $this->percentOf($vatBase, $booking->vat_percent);
        $total = Money::add($subtotal, $serviceCharge, $vat);

        $sum = fn (PaymentType ...$types): string => Money::add(...$booking->payments
            ->filter(fn (Payment $payment) => in_array($payment->type, $types, true))
            ->pluck('amount')
            ->all());

        $paid = Money::subtract($sum(PaymentType::Advance, PaymentType::Payment, PaymentType::DepositAdjustment), $sum(PaymentType::Refund));
        $depositHeld = Money::subtract($sum(PaymentType::Deposit), $sum(PaymentType::DepositAdjustment, PaymentType::DepositRefund));
        $cashInHand = Money::subtract($sum(PaymentType::Advance, PaymentType::Payment, PaymentType::Deposit), $sum(PaymentType::Refund, PaymentType::DepositRefund));

        return new Folio(
            roomTotal: $roomTotal,
            chargesTotal: $chargesTotal,
            discount: Money::round($discount),
            subtotal: $subtotal,
            serviceChargePercent: Money::round($booking->service_charge_percent),
            serviceCharge: $serviceCharge,
            vatPercent: Money::round($booking->vat_percent),
            vat: $vat,
            total: $total,
            paid: $paid,
            balance: Money::subtract($total, $paid),
            depositHeld: $depositHeld,
            cashInHand: $cashInHand,
            lines: $lines,
        );
    }

    /** Days for a span; open spans end on the check-out date when one is given. */
    private function billedDays(BookingRoom $span, CarbonImmutable $today, ?CarbonImmutable $checkOutDate): int
    {
        if ($checkOutDate !== null && ! $span->isReleased() && $span->billed_days_override === null) {
            return $this->stay->days($span->start_date, $checkOutDate, $today);
        }

        return $this->stay->billedDays($span, $today);
    }

    private function roomLineDescription(BookingRoom $span, ?CarbonImmutable $checkOutDate): string
    {
        $end = (! $span->isReleased() && $checkOutDate) ? $checkOutDate : $span->end_date;

        return __('hotel::hotel.room_line', [
            'room' => $span->room?->room_number,
            'from' => $span->start_date->format('d M'),
            'to' => $end?->format('d M Y') ?? __('hotel::hotel.today'),
        ]);
    }

    private function percentOf(string $amount, string $percent): string
    {
        return Money::multiply($amount, bcdiv($percent, '100', 6));
    }
}
