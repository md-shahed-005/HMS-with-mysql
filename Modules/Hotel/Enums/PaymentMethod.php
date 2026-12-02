<?php

namespace Modules\Hotel\Enums;

/**
 * Every payment method the module knows. Only those listed in
 * config('hotel.payment_methods') may be used.
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Card = 'card';
    case Bank = 'bank';

    public function label(): string
    {
        return __('hotel::hotel.payment_method.'.$this->value);
    }

    public function isEnabled(): bool
    {
        return in_array($this->value, config('hotel.payment_methods', []), true);
    }

    /** @return list<self> */
    public static function enabled(): array
    {
        return array_values(array_filter(self::cases(), fn (self $method): bool => $method->isEnabled()));
    }
}
