<?php

namespace App\Support;

use InvalidArgumentException;

final class Decimal
{
    public static function fits(string|int $value, string $maximum, int $scale, bool $wholeNumber = false): bool
    {
        $value = (string) $value;
        $pattern = '/\A\d+(?:\.\d+)?\z/';

        if (! preg_match($pattern, $value)) {
            return false;
        }

        $fraction = str_contains($value, '.') ? substr(strrchr($value, '.'), 1) : '';
        if (strlen($fraction) > $scale || ($wholeNumber && trim($fraction, '0') !== '')) {
            return false;
        }

        return bccomp(bcadd($value, '0', $scale), $maximum, $scale) <= 0;
    }

    public static function fixed(string|int $value, int $scale): string
    {
        $value = (string) $value;
        if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
            throw new InvalidArgumentException('Invalid decimal value.');
        }

        return bcadd($value, '0', $scale);
    }

    public static function round(string|int $value, int $scale): string
    {
        $value = (string) $value;
        if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
            throw new InvalidArgumentException('Invalid decimal value.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $rounded = self::fixed($value, $scale);

        if (isset($fraction[$scale]) && $fraction[$scale] >= '5') {
            $increment = $scale === 0 ? '1' : '0.'.str_repeat('0', $scale - 1).'1';
            $rounded = bcadd($rounded, $increment, $scale);
        }

        return $rounded;
    }

    public static function format(
        string|int $value,
        int $scale,
        string $decimalSeparator = '.',
        string $thousandsSeparator = ','
    ): string {
        $rounded = self::round($value, $scale);
        [$whole, $fraction] = array_pad(explode('.', $rounded, 2), 2, '');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', $thousandsSeparator, $whole);

        return $scale === 0 ? $whole : $whole.$decimalSeparator.$fraction;
    }

    public static function sum(iterable $values, int $scale): string
    {
        $total = $scale === 0 ? '0' : '0.'.str_repeat('0', $scale);

        foreach ($values as $value) {
            $value = (string) $value;
            if (! preg_match('/\A\d+(?:\.\d+)?\z/', $value)) {
                throw new InvalidArgumentException('Invalid decimal value.');
            }

            $total = bcadd($total, $value, $scale);
        }

        return $total;
    }
}
