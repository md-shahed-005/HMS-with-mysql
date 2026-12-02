<?php

namespace Modules\Hotel\Services;

use App\Models\Client;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Modules\Hotel\Models\BookingRoom;
use Modules\Hotel\Models\HotelSetting;

/**
 * Billing days. A billing day runs from the client's day change time (12:00
 * by default) to the same time the next day, in the client's time zone, so
 * 09:00 on the 26th still belongs to the 25th.
 */
class StayCalculator
{
    /** The billing date a moment falls on. */
    public function billingDate(CarbonInterface $moment, string $dayChangeTime, string $timezone): CarbonImmutable
    {
        $local = CarbonImmutable::instance($moment)->setTimezone($timezone);
        $date = $local->startOfDay();

        return $local->format('H:i:s') < $dayChangeTime ? $date->subDay() : $date;
    }

    /** Today's billing date for a client. */
    public function today(int $clientId): CarbonImmutable
    {
        $setting = HotelSetting::forClient($clientId);
        $timezone = Client::query()->whereKey($clientId)->value('timezone') ?? config('app.timezone');

        // a plain calendar date, so it compares directly with the stored DATE columns
        return CarbonImmutable::parse($this->billingDate(now(), $setting->day_change_time, $timezone)->format('Y-m-d'));
    }

    /**
     * Whole billing days of a span: end − start, at least 1. An open span
     * (no end) runs until today.
     */
    public function days(CarbonInterface $start, ?CarbonInterface $end, CarbonInterface $today): int
    {
        $until = $end ?? $today;

        return max(1, (int) CarbonImmutable::instance($start)->startOfDay()->diffInDays(CarbonImmutable::instance($until)->startOfDay(), false));
    }

    /** Days billed for a booking room: the staff override, or the counted days. */
    public function billedDays(BookingRoom $bookingRoom, CarbonInterface $today): int
    {
        return $bookingRoom->billed_days_override ?? $this->days($bookingRoom->start_date, $bookingRoom->end_date, $today);
    }

    /** Rent of a booking room so far (or for its whole span when it has an end). */
    public function rent(BookingRoom $bookingRoom, CarbonInterface $today): string
    {
        return number_format($this->billedDays($bookingRoom, $today) * (float) $bookingRoom->daily_rate, 2, '.', '');
    }
}
