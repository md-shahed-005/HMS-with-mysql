<?php

namespace Modules\Hotel\Enums;

/**
 * Kinds of money movement on a booking. The amount is always positive.
 *
 * - advance / payment: the boarder pays toward the bill.
 * - deposit: security money held, not part of the bill.
 * - deposit_adjustment: held deposit used to pay the bill.
 * - deposit_refund: held deposit given back.
 * - refund: bill money given back (overpaid, or a cancelled booking's advance).
 */
enum PaymentType: string
{
    case Advance = 'advance';
    case Payment = 'payment';
    case Deposit = 'deposit';
    case DepositAdjustment = 'deposit_adjustment';
    case DepositRefund = 'deposit_refund';
    case Refund = 'refund';

    public function label(): string
    {
        return __('hotel::hotel.payment_type.'.$this->value);
    }

    /** True when money leaves the till (needs payments.refund rather than payments.create). */
    public function isOutgoing(): bool
    {
        return in_array($this, [self::DepositRefund, self::Refund], true);
    }

    /**
     * Types staff pick on the booking page (adjustments happen at check-out).
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Advance, self::Payment, self::Deposit, self::Refund, self::DepositRefund];
    }
}
