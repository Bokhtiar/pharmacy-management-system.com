<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact decimal arithmetic with integers, so money never passes through a float.
 *
 * "Cents" are 1/100 (DECIMAL(12,2) columns); "units4" are 1/10000 (the
 * DECIMAL(12,4) per-base-unit prices).
 */
final class Money
{
    public static function cents(string|int|float|null $value): int
    {
        return self::parse($value, 2);
    }

    public static function units4(string|int|float|null $value): int
    {
        return self::parse($value, 4);
    }

    public static function fromCents(int $cents): string
    {
        return self::format($cents, 2);
    }

    public static function fromUnits4(int $units): string
    {
        return self::format($units, 4);
    }

    /**
     * Divide and round half away from zero.
     */
    public static function divide(int $dividend, int $divisor): int
    {
        $sign = ($dividend < 0) === ($divisor < 0) ? 1 : -1;
        $dividend = abs($dividend);
        $divisor = abs($divisor);

        return $sign * intdiv(2 * $dividend + $divisor, 2 * $divisor);
    }

    /**
     * Take a DECIMAL(5,2) percentage of an amount.
     */
    public static function percentOf(int $amount, string|int|float|null $percent): int
    {
        return self::divide($amount * self::cents($percent), 10000);
    }

    /**
     * Split an amount in proportion to the weights. The parts always add up to the amount.
     *
     * @param  array<array-key, int>  $weights
     * @return array<array-key, int>
     */
    public static function allocate(int $amount, array $weights): array
    {
        $totalWeight = array_sum($weights);
        $parts = [];
        $usedWeight = 0;
        $usedAmount = 0;

        foreach ($weights as $key => $weight) {
            $usedWeight += $weight;
            $target = $totalWeight === 0 ? 0 : self::divide($amount * $usedWeight, $totalWeight);
            $parts[$key] = $target - $usedAmount;
            $usedAmount = $target;
        }

        return $parts;
    }

    private static function parse(string|int|float|null $value, int $scale): int
    {
        $value = is_float($value) ? number_format($value, $scale, '.', '') : trim((string) ($value ?? '0'));

        if (preg_match('/^(-?)(\d*)(?:\.(\d*))?$/', $value, $parts) !== 1 || ($parts[2] === '' && ($parts[3] ?? '') === '')) {
            throw new InvalidArgumentException("[{$value}] is not a decimal number.");
        }

        $fraction = $parts[3] ?? '';
        $digits = (int) ($parts[2].str_pad(substr($fraction, 0, $scale), $scale, '0'));

        if ((int) ($fraction[$scale] ?? 0) >= 5) {
            $digits++;
        }

        return $parts[1] === '-' ? -$digits : $digits;
    }

    private static function format(int $value, int $scale): string
    {
        $digits = str_pad((string) abs($value), $scale + 1, '0', STR_PAD_LEFT);

        return ($value < 0 ? '-' : '').substr($digits, 0, -$scale).'.'.substr($digits, -$scale);
    }
}
