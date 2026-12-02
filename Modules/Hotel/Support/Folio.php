<?php

namespace Modules\Hotel\Support;

/**
 * The running bill of a booking at one moment (all amounts are 2-decimal strings).
 *
 * total   = room_total + charges_total − discount + service_charge + vat
 * paid    = advance + payment + deposit_adjustment − refund
 * balance = total − paid (negative = money to give back)
 */
final readonly class Folio
{
    /**
     * @param  list<array{kind: string, description: string, quantity: string, unit_price: string, discount: string, amount: string}>  $lines
     */
    public function __construct(
        public string $roomTotal,
        public string $chargesTotal,
        public string $discount,
        public string $subtotal,
        public string $serviceChargePercent,
        public string $serviceCharge,
        public string $vatPercent,
        public string $vat,
        public string $total,
        public string $paid,
        public string $balance,
        public string $depositHeld,
        public string $cashInHand,
        public array $lines,
    ) {}

    public function isSettled(): bool
    {
        return Money::compare($this->balance, '0') === 0;
    }

    public function owesMoney(): bool
    {
        return Money::compare($this->balance, '0') > 0;
    }

    public function isOverpaid(): bool
    {
        return Money::compare($this->balance, '0') < 0;
    }
}
