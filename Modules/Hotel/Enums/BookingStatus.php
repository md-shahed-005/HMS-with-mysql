<?php

namespace Modules\Hotel\Enums;

/**
 * reserved → checked_in → checked_out, or reserved → cancelled / no_show.
 */
enum BookingStatus: string
{
    case Reserved = 'reserved';
    case CheckedIn = 'checked_in';
    case CheckedOut = 'checked_out';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return __('hotel::hotel.booking_status.'.$this->value);
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Reserved => 'bg-sky-50 text-sky-700 border-sky-200',
            self::CheckedIn => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            self::CheckedOut => 'bg-slate-100 text-slate-600 border-slate-200',
            self::Cancelled => 'bg-rose-50 text-rose-700 border-rose-200',
            self::NoShow => 'bg-amber-50 text-amber-700 border-amber-200',
        };
    }

    /** Statuses whose rooms are taken (reserved or in the house). */
    public function holdsRooms(): bool
    {
        return in_array($this, self::roomHolding(), true);
    }

    /** @return list<self> */
    public static function roomHolding(): array
    {
        return [self::Reserved, self::CheckedIn];
    }

    /** @return list<string> */
    public static function roomHoldingValues(): array
    {
        return array_map(fn (self $status): string => $status->value, self::roomHolding());
    }
}
