<?php

namespace App\Support;

class Rupiah
{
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
