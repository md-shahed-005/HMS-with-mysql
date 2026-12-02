<?php

namespace App\Support;

/**
 * Builds a Tailwind-style 50–950 shade scale from one brand color.
 *
 * The given color becomes shade 600 (the main button/link color); lighter
 * shades mix it with white and darker shades mix it with black.
 */
final class BrandPalette
{
    public const DEFAULT_COLOR = '#4f46e5';

    /**
     * Shade => [mix target, amount of that target]. Shade 600 is the color itself.
     *
     * @var array<int, array{0: 'white'|'black'|null, 1: float}>
     */
    private const SHADES = [
        50 => ['white', 0.95],
        100 => ['white', 0.9],
        200 => ['white', 0.75],
        300 => ['white', 0.6],
        400 => ['white', 0.35],
        500 => ['white', 0.15],
        600 => [null, 0.0],
        700 => ['black', 0.15],
        800 => ['black', 0.3],
        900 => ['black', 0.45],
        950 => ['black', 0.6],
    ];

    /**
     * @return array<int, string> Shade => "r g b" (space separated, for rgb(var() / alpha))
     */
    public static function fromHex(?string $hex): array
    {
        [$red, $green, $blue] = self::toRgb($hex);

        $palette = [];

        foreach (self::SHADES as $shade => [$target, $amount]) {
            $mixWith = $target === 'white' ? 255 : 0;

            $palette[$shade] = implode(' ', array_map(
                fn (int $channel): int => (int) round($channel + ($mixWith - $channel) * $amount),
                [$red, $green, $blue],
            ));
        }

        return $palette;
    }

    /** CSS custom properties for the palette, e.g. "--brand-600: 79 70 229;". */
    public static function cssVariables(?string $hex): string
    {
        return collect(self::fromHex($hex))
            ->map(fn (string $rgb, int $shade): string => "--brand-{$shade}: {$rgb};")
            ->implode(' ');
    }

    public static function isValidHex(?string $hex): bool
    {
        return is_string($hex) && preg_match('/^#[0-9a-fA-F]{6}$/', $hex) === 1;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function toRgb(?string $hex): array
    {
        $hex = self::isValidHex($hex) ? $hex : self::DEFAULT_COLOR;

        return [
            hexdec(substr($hex, 1, 2)),
            hexdec(substr($hex, 3, 2)),
            hexdec(substr($hex, 5, 2)),
        ];
    }
}
