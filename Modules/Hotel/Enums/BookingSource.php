<?php

namespace Modules\Hotel\Enums;

/** How the booking reached the front desk. */
enum BookingSource: string
{
    case WalkIn = 'walk_in';
    case Phone = 'phone';
    case Referral = 'referral';
    case Online = 'online';

    public function label(): string
    {
        return __('hotel::hotel.booking_source.'.$this->value);
    }
}
