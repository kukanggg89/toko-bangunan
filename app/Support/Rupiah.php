<?php

namespace App\Support;

final class Rupiah
{
    public static function format(int|float|string|null $amount): string
    {
        return 'Rp '.number_format((int) $amount, 0, ',', '.');
    }

    public static function short(int|float $amount): string
    {
        return match (true) {
            $amount >= 1_000_000_000 => 'Rp '.self::oneDecimal($amount / 1_000_000_000).' M',
            $amount >= 1_000_000 => 'Rp '.self::oneDecimal($amount / 1_000_000).' jt',
            $amount >= 1_000 => 'Rp '.self::oneDecimal($amount / 1_000).' rb',
            default => self::format($amount),
        };
    }

    private static function oneDecimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
