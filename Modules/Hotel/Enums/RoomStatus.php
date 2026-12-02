<?php

namespace Modules\Hotel\Enums;

/**
 * Whether a room may be booked at all. Whether it is free on given dates is
 * worked out from bookings, never stored here.
 */
enum RoomStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return __('hotel::hotel.room_status.'.$this->value);
    }

    /** Tailwind classes for the status badge. */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::Maintenance => 'bg-amber-50 text-amber-700 border-amber-200',
            self::Inactive => 'bg-slate-100 text-slate-500 border-slate-200',
        };
    }
}
