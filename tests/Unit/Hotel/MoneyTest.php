<?php

namespace Tests\Unit\Hotel;

use Modules\Hotel\Support\Money;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    #[TestWith(['1.5', '33.33', '50.00'])] // 49.995 rounds up
    #[TestWith(['3', '0.1', '0.30'])] // no float drift
    #[TestWith(['2.25', '120', '270.00'])]
    public function test_multiplies_and_rounds_half_up_to_two_places(string $quantity, string $price, string $expected): void
    {
        $this->assertSame($expected, Money::multiply($quantity, $price));
    }

    public function test_adds_many_values_exactly(): void
    {
        $this->assertSame('0.30', Money::add('0.1', '0.1', '0.1'));
        $this->assertSame('0.00', Money::add());
    }

    public function test_negative_values_round_away_from_zero(): void
    {
        $this->assertSame('-1.01', Money::round('-1.005'));
        $this->assertSame('-5.00', Money::negate('5'));
    }

    public function test_compares_values(): void
    {
        $this->assertSame(1, Money::compare('10.01', '10'));
        $this->assertSame(0, Money::compare('10.00', '10'));
        $this->assertSame(-1, Money::compare('-0.01', '0'));
    }
}
