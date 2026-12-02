<?php

namespace Tests\Unit\Hotel;

use Carbon\CarbonImmutable;
use Modules\Hotel\Services\StayCalculator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class StayCalculatorTest extends TestCase
{
    private function calculator(): StayCalculator
    {
        return new StayCalculator;
    }

    #[TestWith(['2026-12-10 03:59:59', '12:00:00', '2026-12-09'])] // 09:59 in Dhaka: still yesterday
    #[TestWith(['2026-12-10 06:00:00', '12:00:00', '2026-12-10'])] // 12:00 in Dhaka: the new day starts
    #[TestWith(['2026-12-10 07:00:00', '14:00:00', '2026-12-09'])] // 13:00 in Dhaka with a 14:00 change time
    #[TestWith(['2026-12-10 19:00:00', '12:00:00', '2026-12-10'])] // 01:00 on the 11th in Dhaka: still the 10th
    public function test_billing_date_follows_the_day_change_time_in_the_client_time_zone(string $utcMoment, string $dayChange, string $expected): void
    {
        $date = $this->calculator()->billingDate(CarbonImmutable::parse($utcMoment, 'UTC'), $dayChange, 'Asia/Dhaka');

        $this->assertSame($expected, $date->format('Y-m-d'));
    }

    public function test_a_closed_span_counts_the_nights_between_its_dates(): void
    {
        $days = $this->calculator()->days(CarbonImmutable::parse('2026-12-10'), CarbonImmutable::parse('2026-12-13'), CarbonImmutable::parse('2026-12-11'));

        $this->assertSame(3, $days);
    }

    public function test_an_open_span_counts_up_to_today(): void
    {
        $days = $this->calculator()->days(CarbonImmutable::parse('2026-12-10'), null, CarbonImmutable::parse('2026-12-15'));

        $this->assertSame(5, $days);
    }

    public function test_a_span_is_billed_at_least_one_day(): void
    {
        $days = $this->calculator()->days(CarbonImmutable::parse('2026-12-10'), null, CarbonImmutable::parse('2026-12-10'));

        $this->assertSame(1, $days);
    }
}
