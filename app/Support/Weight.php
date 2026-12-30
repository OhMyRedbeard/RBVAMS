<?php

namespace App\Support;

/**
 * Weight unit helpers.
 *
 * Weights are stored in pounds. Each airframe records its own display unit
 * ("lbs" or "kg"), taken from the SimBrief airframe data or the default.
 */
class Weight
{
    public const LBS_PER_KG = 2.2046226218;

    public const UNIT_LBS = 'lbs';

    public const UNIT_KG = 'kg';

    public const MAX_LBS = 2000000;

    /**
     * @var array<string, string>
     */
    public const UNITS = [
        self::UNIT_LBS => 'Pounds (lb)',
        self::UNIT_KG => 'Kilograms (kg)',
    ];

    public static function normalize(?string $unit): string
    {
        return strtolower(trim((string) $unit)) === self::UNIT_KG ? self::UNIT_KG : self::UNIT_LBS;
    }

    public static function label(?string $unit = null): string
    {
        return static::normalize($unit) === self::UNIT_KG ? 'kg' : 'lb';
    }

    /**
     * Convert an entered weight in the given unit to pounds.
     */
    public static function toLbs(int|float|string|null $value, ?string $unit = null): int
    {
        $number = (float) ($value ?? 0);

        return (int) round(static::normalize($unit) === self::UNIT_KG
            ? $number * self::LBS_PER_KG
            : $number);
    }

    /**
     * Convert a stored pound weight to a whole number in the given unit.
     */
    public static function fromLbs(int|float|string|null $lbs, ?string $unit = null): int
    {
        $number = (float) ($lbs ?? 0);

        return (int) round(static::normalize($unit) === self::UNIT_KG
            ? $number / self::LBS_PER_KG
            : $number);
    }

    public static function format(int|float|string|null $lbs, ?string $unit = null): string
    {
        return number_format(static::fromLbs($lbs, $unit)).' '.static::label($unit);
    }

    /**
     * Largest weight a form may accept in the given unit for the database limit.
     */
    public static function maxInput(?string $unit = null): int
    {
        return static::normalize($unit) === self::UNIT_KG
            ? (int) floor(self::MAX_LBS / self::LBS_PER_KG)
            : self::MAX_LBS;
    }

    /**
     * Largest whole-number input in the given unit that converts back to at most
     * the stored pound limit. Matches server validation boundaries exactly.
     */
    public static function maxInputForLbs(int $lbs, ?string $unit = null): int
    {
        if (static::normalize($unit) !== self::UNIT_KG) {
            return max(0, $lbs);
        }

        $kg = max(0, static::fromLbs($lbs, self::UNIT_KG));

        while ($kg > 0 && static::toLbs($kg, self::UNIT_KG) > $lbs) {
            $kg--;
        }

        while (static::toLbs($kg + 1, self::UNIT_KG) <= $lbs) {
            $kg++;
        }

        return $kg;
    }
}
