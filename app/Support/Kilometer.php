<?php

namespace App\Support;

final class Kilometer
{
    public static function format(float $km): string
    {
        return rtrim(rtrim(number_format($km, 1, ',', '.'), '0'), ',');
    }
}
