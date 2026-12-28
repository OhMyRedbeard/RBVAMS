<?php

namespace App\Support;

class Money
{
    /**
     * Convert a decimal amount to integer cents for exact addition and subtraction.
     */
    public static function toCents(string|int|float|null $amount): int
    {
        return (int) round(((float) ($amount ?? 0)) * 100);
    }

    /**
     * Convert integer cents back to a decimal string suitable for the database.
     */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
