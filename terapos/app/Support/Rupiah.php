<?php

namespace App\Support;

class Rupiah
{
    public static function format(mixed $value): string
    {
        $amount = round((float) $value, 2);
        $decimals = abs($amount - round($amount)) < 0.000001 ? 0 : 2;

        return number_format($amount, $decimals, ',', '.');
    }

    public static function normalize(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        $value = trim($value);
        if (str_contains($value, ',')) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }
        if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $value)) {
            return str_replace('.', '', $value);
        }
        return $value;
    }
}
