<?php

namespace Modules\Hotel\Enums;

/** What an add-on line on a booking's bill is for. */
enum ChargeType: string
{
    case Item = 'item';
    case EarlyCheckIn = 'early_check_in';
    case LateCheckOut = 'late_check_out';
    case Damage = 'damage';
    case Other = 'other';

    public function label(): string
    {
        return __('hotel::hotel.charge_type.'.$this->value);
    }

    /**
     * Types staff type in by hand (no inventory item).
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::EarlyCheckIn, self::LateCheckOut, self::Damage, self::Other];
    }
}
