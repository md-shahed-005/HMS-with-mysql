<?php

namespace Tests\Unit;

use App\Support\BrandPalette;
use PHPUnit\Framework\TestCase;

class BrandPaletteTest extends TestCase
{
    public function test_the_chosen_color_becomes_shade_600(): void
    {
        $palette = BrandPalette::fromHex('#0f766e');

        $this->assertSame('15 118 110', $palette[600]);
        $this->assertSame([50, 100, 200, 300, 400, 500, 600, 700, 800, 900, 950], array_keys($palette));
    }

    public function test_lighter_shades_mix_with_white_and_darker_shades_with_black(): void
    {
        $palette = BrandPalette::fromHex('#000000');
        $this->assertSame('242 242 242', $palette[50]);

        $palette = BrandPalette::fromHex('#ffffff');
        $this->assertSame('102 102 102', $palette[950]);
    }

    public function test_invalid_colors_fall_back_to_the_default(): void
    {
        $default = BrandPalette::fromHex(BrandPalette::DEFAULT_COLOR);

        $this->assertSame($default, BrandPalette::fromHex('red; } body { display:none'));
        $this->assertSame($default, BrandPalette::fromHex(null));
    }
}
