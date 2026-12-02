<?php

namespace Modules\Hotel\Enums;

/**
 * Kinds of stock change. Purchase and return add stock; sale, issue and
 * damage remove it; an adjustment may go either way.
 */
enum StockMovementType: string
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Issue = 'issue';
    case Return = 'return';
    case Adjustment = 'adjustment';
    case Damage = 'damage';

    public function label(): string
    {
        return __('hotel::hotel.stock_type.'.$this->value);
    }

    /** +1 adds stock, -1 removes it, 0 means the sign comes from the entered quantity. */
    public function direction(): int
    {
        return match ($this) {
            self::Purchase, self::Return => 1,
            self::Sale, self::Issue, self::Damage => -1,
            self::Adjustment => 0,
        };
    }

    /**
     * Types staff enter on the stock screen; the others come from charges.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::Purchase, self::Adjustment, self::Damage];
    }
}
