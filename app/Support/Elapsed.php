<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class Elapsed
{
    private const STEPS = [
        [86400, 'hari'],
        [3600, 'jam'],
        [60, 'mnt'],
    ];

    public static function since(CarbonInterface|string $at, ?CarbonInterface $now = null): string
    {
        $at = CarbonImmutable::parse($at);
        $seconds = (int) floor(($now ?? CarbonImmutable::now())->getTimestamp() - $at->getTimestamp());

        foreach (self::STEPS as [$size, $unit]) {
            if ($seconds < $size) {
                continue;
            }

            $amount = intdiv($seconds, $size);

            return match (true) {
                $unit === 'hari' && $amount >= 7 => $at->translatedFormat('j M'),
                $unit === 'hari' && $amount === 1 => 'kemarin',
                default => "{$amount} {$unit} lalu",
            };
        }

        return 'baru saja';
    }
}
