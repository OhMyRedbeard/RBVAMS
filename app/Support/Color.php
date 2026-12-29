<?php

namespace App\Support;

/**
 * Small colour helpers used to derive a full palette from the colours an
 * administrator picks in Admin → Appearance.
 */
class Color
{
    /**
     * Normalise a hex colour to lowercase #rrggbb, or return the fallback.
     */
    public static function normalize(?string $value, ?string $fallback = null): ?string
    {
        $value = trim((string) $value);

        if (preg_match('/^#([0-9a-fA-F]{3})$/', $value, $matches)) {
            $short = strtolower($matches[1]);

            return '#'.$short[0].$short[0].$short[1].$short[1].$short[2].$short[2];
        }

        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            return strtolower($value);
        }

        return $fallback !== null ? self::normalize($fallback) : null;
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    public static function rgb(string $hex): array
    {
        $hex = ltrim((string) self::normalize($hex, '#000000'), '#');

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Mix two colours. $weight is the amount of $b in the result (0 to 1).
     */
    public static function mix(string $a, string $b, float $weight): string
    {
        $weight = max(0.0, min(1.0, $weight));
        [$ar, $ag, $ab] = self::rgb($a);
        [$br, $bg, $bb] = self::rgb($b);

        $red = (int) round($ar + ($br - $ar) * $weight);
        $green = (int) round($ag + ($bg - $ag) * $weight);
        $blue = (int) round($ab + ($bb - $ab) * $weight);

        return sprintf('#%02x%02x%02x', $red, $green, $blue);
    }

    public static function lighten(string $hex, float $amount): string
    {
        return self::mix($hex, '#ffffff', $amount);
    }

    public static function darken(string $hex, float $amount): string
    {
        return self::mix($hex, '#000000', $amount);
    }

    public static function rgba(string $hex, float $alpha): string
    {
        [$red, $green, $blue] = self::rgb($hex);
        $alpha = max(0.0, min(1.0, $alpha));

        return sprintf('rgba(%d, %d, %d, %s)', $red, $green, $blue, rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.') ?: '0');
    }

    /**
     * Relative luminance (WCAG 2.x), from 0 for black to 1 for white.
     */
    public static function luminance(string $hex): float
    {
        $channels = array_map(static function (int $value): float {
            $channel = $value / 255;

            return $channel <= 0.03928
                ? $channel / 12.92
                : (($channel + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /**
     * WCAG contrast ratio between two colours, from 1 to 21.
     */
    public static function contrastRatio(string $a, string $b): float
    {
        $light = max(self::luminance($a), self::luminance($b));
        $dark = min(self::luminance($a), self::luminance($b));

        return ($light + 0.05) / ($dark + 0.05);
    }

    /**
     * Pick white or dark ink for text placed on the given background. For
     * mid-tone backgrounds where neither reaches 4.5:1, fall back to pure
     * black or pure white, whichever gives the stronger contrast.
     */
    public static function contrastText(string $background): string
    {
        $white = '#ffffff';
        $ink = '#0b1b2b';
        $whiteRatio = self::contrastRatio($background, $white);
        $inkRatio = self::contrastRatio($background, $ink);

        if (max($whiteRatio, $inkRatio) >= 4.5) {
            return $whiteRatio >= $inkRatio ? $white : $ink;
        }

        return $whiteRatio >= self::contrastRatio($background, '#000000') ? $white : '#000000';
    }

    /**
     * Return $color when it meets the minimum contrast on $background. Otherwise
     * blend it toward $fallback (the surface's primary ink) until it does. This
     * keeps muted, faint and highlight tokens legible for any chosen header colour.
     */
    public static function ensureContrast(string $color, string $background, float $minimum = 4.5, ?string $fallback = null): string
    {
        if (self::contrastRatio($color, $background) >= $minimum) {
            return $color;
        }

        $fallback = $fallback ?? self::contrastText($background);

        if (self::contrastRatio($fallback, $background) < $minimum) {
            $extreme = self::contrastRatio('#000000', $background) >= self::contrastRatio('#ffffff', $background) ? '#000000' : '#ffffff';

            if (self::contrastRatio($extreme, $background) > self::contrastRatio($fallback, $background)) {
                $fallback = $extreme;
            }
        }

        if (self::contrastRatio($fallback, $background) < $minimum) {
            return $fallback;
        }

        $low = 0.0;
        $high = 1.0;
        $best = $fallback;

        for ($i = 0; $i < 14; $i++) {
            $weight = ($low + $high) / 2;
            $candidate = self::mix($color, $fallback, $weight);

            if (self::contrastRatio($candidate, $background) >= $minimum) {
                $high = $weight;
                $best = $candidate;
            } else {
                $low = $weight;
            }
        }

        return $best;
    }
}
