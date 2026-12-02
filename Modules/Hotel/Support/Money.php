<?php

namespace Modules\Hotel\Support;

/**
 * Exact decimal arithmetic for money and quantities (bcmath), rounded half
 * up to 2 places, so bills never drift by a paisa through float maths.
 * Every method takes and returns numeric strings.
 */
final class Money
{
    private const WORKING_SCALE = 6;

    public static function multiply(string|int|float $left, string|int|float $right): string
    {
        return self::round(bcmul(self::normalize($left), self::normalize($right), self::WORKING_SCALE));
    }

    public static function add(string|int|float ...$values): string
    {
        $total = '0';

        foreach ($values as $value) {
            $total = bcadd($total, self::normalize($value), self::WORKING_SCALE);
        }

        return self::round($total);
    }

    public static function subtract(string|int|float $left, string|int|float $right): string
    {
        return self::round(bcsub(self::normalize($left), self::normalize($right), self::WORKING_SCALE));
    }

    public static function negate(string|int|float $value): string
    {
        return self::subtract('0', $value);
    }

    /** -1, 0 or 1. */
    public static function compare(string|int|float $left, string|int|float $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), 2);
    }

    /** Round half up (away from zero) to 2 decimal places. */
    public static function round(string|int|float $value): string
    {
        $value = self::normalize($value);
        $offset = str_starts_with($value, '-') ? '-0.005' : '0.005';

        return bcadd(bcadd($value, $offset, self::WORKING_SCALE), '0', 2);
    }

    private static function normalize(string|int|float $value): string
    {
        if (is_float($value)) {
            return number_format($value, self::WORKING_SCALE, '.', '');
        }

        $value = trim((string) $value);

        return $value === '' ? '0' : $value;
    }
}
