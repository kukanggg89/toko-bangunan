<?php

namespace App\Support;

use App\Enums\OrderStatus;
use Carbon\CarbonImmutable;

final class OwnerDemoData
{
    public static function monthSummary(CarbonImmutable $today): array
    {
        $days = self::dailySales($today->startOfMonth(), $today);

        return [
            'online' => array_sum(array_column($days, 'online')),
            'store' => array_sum(array_column($days, 'store')),
            'online_orders' => array_sum(array_column($days, 'online_orders')),
            'store_notes' => array_sum(array_column($days, 'store_notes')),
        ];
    }

    public static function salesSeries(CarbonImmutable $today): array
    {
        $currentMonth = $today->startOfMonth();
        $days = self::dailySales($currentMonth->subMonths(12), $today);

        return [
            '7d' => self::dailySeries(array_slice($days, -7), 'D j'),
            '30d' => self::dailySeries(array_slice($days, -30), 'j M'),
            '12m' => self::monthlySeries(array_filter($days, fn (array $day) => $day['date']->lt($currentMonth))),
        ];
    }

    public static function actionQueue(CarbonImmutable $now): array
    {
        $orders = [
            ['buyer' => 'Dedi Kurniawan', 'status' => OrderStatus::Processing, 'method' => 'Kirim', 'total' => 2150000, 'minutes_ago' => 1800],
            ['buyer' => 'Budi Santoso', 'status' => OrderStatus::Processing, 'method' => 'Ambil', 'total' => 488000, 'minutes_ago' => 1570],
            ['buyer' => 'Siti Rahmawati', 'status' => OrderStatus::Processing, 'method' => 'Kirim', 'total' => 3420000, 'minutes_ago' => 310],
            ['buyer' => 'Agus Pratama', 'status' => OrderStatus::AwaitingConfirmation, 'method' => 'Ambil', 'total' => 610000, 'minutes_ago' => 125],
            ['buyer' => 'Rina Wulandari', 'status' => OrderStatus::AwaitingConfirmation, 'method' => 'Kirim', 'total' => 1865000, 'minutes_ago' => 25],
        ];

        return array_map(function (array $order, int $index) use ($now) {
            $createdAt = $now->subMinutes($order['minutes_ago']);

            return $order + [
                'number' => 'TB-'.$createdAt->format('Ymd').'-'.str_pad((string) ($index + 3), 4, '0', STR_PAD_LEFT),
                'created_at' => $createdAt,
            ];
        }, $orders, array_keys($orders));
    }

    public static function lowStock(): array
    {
        $variants = [
            ['name' => 'Semen Merdeka 50 kg', 'stock' => 12, 'min_stock' => 15, 'unit' => 'sak', 'sold_per_day' => 3.1],
            ['name' => 'Koral', 'stock' => 2, 'min_stock' => 2, 'unit' => 'colt', 'sold_per_day' => 0.4],
            ['name' => 'Besi Beton 10 mm', 'stock' => 18, 'min_stock' => 20, 'unit' => 'batang', 'sold_per_day' => 2.5],
            ['name' => 'Kayu Meranti 4×6×400 cm', 'stock' => 9, 'min_stock' => 10, 'unit' => 'batang', 'sold_per_day' => 0.9],
            ['name' => 'Kanal C', 'stock' => 14, 'min_stock' => 15, 'unit' => 'batang', 'sold_per_day' => 0],
        ];

        $variants = array_map(fn (array $variant) => $variant + [
            'days_left' => $variant['sold_per_day'] > 0 ? (int) floor($variant['stock'] / $variant['sold_per_day']) : null,
        ], $variants);

        usort($variants, fn (array $a, array $b) => ($a['days_left'] ?? PHP_INT_MAX) <=> ($b['days_left'] ?? PHP_INT_MAX));

        return $variants;
    }

    private static function dailySales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = [];

        for ($date = $from->startOfDay(); $date->lte($to); $date = $date->addDay()) {
            $onlineOrders = 3 + (int) floor(self::noise($date, 1) * 3);
            $storeNotes = ($date->isWeekend() ? 8 : 5) + (int) floor(self::noise($date, 2) * 4);

            $days[] = [
                'date' => $date,
                'online' => self::roundToFiveHundred($onlineOrders * (450000 + self::noise($date, 3) * 300000)),
                'store' => self::roundToFiveHundred($storeNotes * (280000 + self::noise($date, 4) * 220000)),
                'online_orders' => $onlineOrders,
                'store_notes' => $storeNotes,
            ];
        }

        return $days;
    }

    private static function dailySeries(array $days, string $labelFormat): array
    {
        return [
            'labels' => array_map(fn (array $day) => $day['date']->translatedFormat($labelFormat), $days),
            'titles' => array_map(fn (array $day) => $day['date']->translatedFormat('l, j F Y'), $days),
            'online' => array_column($days, 'online'),
            'store' => array_column($days, 'store'),
        ];
    }

    private static function monthlySeries(array $days): array
    {
        $months = [];

        foreach ($days as $day) {
            $key = $day['date']->format('Y-m');
            $months[$key] ??= ['date' => $day['date'], 'online' => 0, 'store' => 0];
            $months[$key]['online'] += $day['online'];
            $months[$key]['store'] += $day['store'];
        }

        return [
            'labels' => array_map(fn (array $month) => $month['date']->translatedFormat('M'), array_values($months)),
            'titles' => array_map(fn (array $month) => $month['date']->translatedFormat('F Y'), array_values($months)),
            'online' => array_column($months, 'online'),
            'store' => array_column($months, 'store'),
        ];
    }

    private static function noise(CarbonImmutable $date, int $salt): float
    {
        $value = sin(($date->year * 366 + $date->dayOfYear) * 12.9898 + $salt * 78.233) * 43758.5453;

        return $value - floor($value);
    }

    private static function roundToFiveHundred(float $amount): int
    {
        return (int) round($amount / 500) * 500;
    }
}
