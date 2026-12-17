<?php

namespace App\Support;

final class ColorPalette
{
    private const DEFAULT = '#ea580c';

    /** tom => [cor da mistura (255 = branco, 0 = preto), quantidade]. O tom 600 é a própria cor. */
    private const STEPS = [
        50 => [255, 0.92],
        100 => [255, 0.84],
        200 => [255, 0.68],
        300 => [255, 0.50],
        400 => [255, 0.28],
        500 => [255, 0.12],
        600 => null,
        700 => [0, 0.16],
        800 => [0, 0.32],
        900 => [0, 0.50],
    ];

    /** @return array<int, string> */
    public static function shades(string $hex): array
    {
        $rgb = self::rgb($hex);
        $hex = sprintf('#%02x%02x%02x', ...$rgb);

        $shades = [];

        foreach (self::STEPS as $shade => $mix) {
            if ($mix === null) {
                $shades[$shade] = $hex;

                continue;
            }

            $channels = array_map(
                fn ($channel) => (int) round($channel + ($mix[0] - $channel) * $mix[1]),
                $rgb
            );

            $shades[$shade] = sprintf('#%02x%02x%02x', ...$channels);
        }

        return $shades;
    }

    /** Cor do texto sobre a cor da marca: branco se o contraste for pelo menos 4,5:1, senão escuro. */
    public static function onColor(string $hex): string
    {
        [$r, $g, $b] = self::rgb($hex);

        $linear = function (int $channel) {
            $c = $channel / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        $luminance = 0.2126 * $linear($r) + 0.7152 * $linear($g) + 0.0722 * $linear($b);

        return (1.05 / ($luminance + 0.05)) >= 4.5 ? '#ffffff' : '#1c1917';
    }

    /** @return array{0: int, 1: int, 2: int} */
    private static function rgb(string $hex): array
    {
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
            $hex = self::DEFAULT;
        }

        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }
}
