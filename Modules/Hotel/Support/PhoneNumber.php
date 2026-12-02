<?php

namespace Modules\Hotel\Support;

/**
 * Bangladeshi phone numbers. Numbers are stored in the local 11-digit form
 * (01XXXXXXXXX) so a search finds them however staff typed them.
 */
final class PhoneNumber
{
    /** A Bangladeshi mobile number in local form: 01, an operator digit 3–9, then 8 digits. */
    public const BD_MOBILE_PATTERN = '/^01[3-9]\d{8}$/';

    /**
     * Remove spaces, dashes and brackets, and turn +880 / 880 / 00880 into the local 0.
     * Text that is not a number is returned trimmed, unchanged otherwise.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $compact = preg_replace('/[\s\-().]/', '', trim($phone));

        if (preg_match('/^(?:\+|00)?880(1\d{9})$/', $compact, $matches) === 1) {
            return '0'.$matches[1];
        }

        return $compact;
    }

    public static function isBangladeshiMobile(?string $phone): bool
    {
        return preg_match(self::BD_MOBILE_PATTERN, (string) self::normalize($phone)) === 1;
    }
}
