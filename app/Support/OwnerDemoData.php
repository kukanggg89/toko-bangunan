<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreSetting;
use App\Models\Unit;
use App\Services\FulfillmentService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class OwnerDemoData
{
    public const OWNER_NAME = 'Pak Hendra';

    private const BUYERS = [
        ['Rina Kusuma', 'user@mail.com', '081388214402', 64],
        ['Budi Santoso', 'budi.santoso@mail.com', '081320451187', 60],
        ['Siti Rahmawati', 'siti.rahma@mail.com', '085711239904', 57],
        ['Agus Pratama', 'agus.pratama@mail.com', '081290017745', 51],
        ['Dedi Kurniawan', 'dedi.kurniawan@mail.com', '087884520031', 48],
        ['Wahyu Hidayat', 'wahyu.hidayat@mail.com', '081511478820', 44],
        ['Lestari Ayuningtyas', 'lestari.ayu@mail.com', '082114096673', 39],
        ['Joko Susilo', 'joko.susilo@mail.com', '081398826410', 35],
        ['Maya Anggraini', 'maya.anggraini@mail.com', '085693310758', 30],
        ['Fajar Nugroho', 'fajar.nugroho@mail.com', '081246657012', 26],
        ['Yuni Setiawati', 'yuni.setia@mail.com', '087771204459', 21],
        ['Hendro Wibowo', 'hendro.wibowo@mail.com', '081387760194', 17],
    ];

    private const INACTIVE_BUYERS = ['hendro.wibowo@mail.com'];

    private const ADDRESSES = [
        ['Jl. Cendana Blok B No. 7, Mekar Jaya, Kec. Sukmajaya, Depok', -6.398200, 106.842100],
        ['Jl. Nusantara Raya No. 41, Beji, Depok', -6.381500, 106.818900],
        ['Perum Taman Duta Blok C2 No. 9, Cisalak, Sukmajaya, Depok', -6.388900, 106.861300],
        ['Jl. Raya Bogor Km 31 No. 12, Cimanggis, Depok', -6.379600, 106.866700],
        ['Jl. Tole Iskandar Gg. Mawar No. 3, Sukamaju, Depok', -6.409400, 106.829800],
        ['Griya Depok Asri Blok F No. 15, Bojong Pondok Terong, Cipayung, Depok', -6.420700, 106.808100],
        ['Jl. Juanda No. 88, Kemiri Muka, Beji, Depok', -6.372300, 106.833600],
        ['Jl. Pitara Raya No. 20, Pancoran Mas, Depok', -6.414300, 106.800400],
    ];

    private const OWNER_CANCEL_REASONS = [
        'Pembeli minta batal lewat WhatsApp.',
        'Stok di gudang ternyata kurang.',
        'Pembeli salah pilih varian, diganti pesanan baru.',
    ];

    private const QUANTITY_BY_UNIT = [
        'sak' => [2, 20], 'batang' => [4, 30], 'colt' => [1, 2], 'kaleng' => [1, 4],
        'buah' => [1, 5], 'botol' => [1, 4],
    ];

    private static array $cache = [];

    public static function catalog(): array
    {
        return self::$cache['catalog'] ??= Product::query()
            ->with(['category', 'images', 'variants' => fn ($query) => $query->withStock()->with(['brand', 'unit'])->orderBy('id')])
            ->orderBy('category_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'category_id' => $product->category_id,
                'category' => $product->category->name,
                'is_active' => $product->is_active,
                'image' => self::webImage($product->images->first()?->url),
                'images' => $product->images->map(fn ($image) => self::webImage($image->url))->all(),
                'variants' => $product->variants->map(fn (ProductVariant $variant): array => [
                    'id' => $variant->id,
                    'product_id' => $product->id,
                    'name' => implode(' ', array_filter([$product->name, str_contains($product->name, (string) $variant->brandName()) ? null : $variant->brandName(), $variant->variant_name])),
                    'brand' => $variant->brandName(),
                    'variant_name' => $variant->variant_name,
                    'unit' => $variant->unit->name,
                    'price' => $variant->price,
                    'min_stock' => $variant->min_stock,
                    'stock' => $variant->availableStock(),
                    'is_active' => $variant->is_active,
                    'calculator_basis' => $variant->calculator_basis,
                    'capacity_per_unit' => $variant->capacity_per_unit === null ? null : (float) $variant->capacity_per_unit,
                    'waste_percent' => (int) $variant->waste_percent,
                ])->all(),
            ])
            ->all();
    }

    public static function categories(): array
    {
        $productCounts = collect(self::catalog())->countBy('category_id');

        return Category::orderBy('name')->get()
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
                'products' => $productCounts[$category->id] ?? 0,
            ])
            ->all();
    }

    public static function units(): array
    {
        return Unit::orderBy('name')->pluck('name')->all();
    }

    public static function brands(): array
    {
        return Brand::where('name', '!=', Brand::NONE)->orderBy('name')->pluck('name')->all();
    }

    public static function variants(): array
    {
        return collect(self::catalog())
            ->flatMap(fn (array $product) => array_map(fn (array $variant) => $variant + ['image' => $product['image']], $product['variants']))
            ->all();
    }

    public static function sellableVariants(): array
    {
        $activeProducts = collect(self::catalog())->where('is_active', true)->pluck('id')->all();

        return array_values(array_filter(
            self::variants(),
            fn (array $variant) => $variant['is_active'] && in_array($variant['product_id'], $activeProducts, true),
        ));
    }

    public static function settings(): array
    {
        return StoreSetting::values() + ['shipping_rates' => app(FulfillmentService::class)->rates()];
    }

    public static function openDates(CarbonImmutable $from, int $count): array
    {
        $closedDays = array_map('intval', array_filter(explode(',', StoreSetting::values()['closed_days'] ?? ''), 'strlen'));
        $dates = [];

        for ($date = $from->startOfDay(); count($dates) < $count; $date = $date->addDay()) {
            if (! in_array($date->dayOfWeek, $closedDays, true)) {
                $dates[] = ['key' => $date->toDateString(), 'label' => $date->translatedFormat('D, j M')];
            }
        }

        return $dates;
    }

    public static function orders(CarbonImmutable $now): array
    {
        return self::$cache['orders'.$now->toDateString()] ??= self::generateOrders($now);
    }

    public static function storeSales(CarbonImmutable $now): array
    {
        return self::$cache['sales'.$now->toDateString()] ??= self::generateStoreSales($now);
    }

    public static function findOrder(CarbonImmutable $now, string $number): ?array
    {
        return collect(self::orders($now))->firstWhere('number', $number);
    }

    public static function findStoreSale(CarbonImmutable $now, string $number): ?array
    {
        return collect(self::storeSales($now))->firstWhere('number', $number);
    }

    public static function buyers(CarbonImmutable $now): array
    {
        $orders = collect(self::orders($now))->groupBy('buyer_email');

        return array_map(function (array $buyer) use ($now, $orders): array {
            [$name, $email, $phone, $joinedDaysAgo] = $buyer;
            $buyerOrders = $orders->get($email, collect());

            return [
                'id' => crc32($email),
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'is_active' => ! in_array($email, self::INACTIVE_BUYERS, true),
                'joined_at' => $now->subDays($joinedDaysAgo)->toIso8601String(),
                'orders' => $buyerOrders->count(),
                'running_orders' => $buyerOrders->whereNotIn('status', [OrderStatus::Completed->value, OrderStatus::Cancelled->value])->count(),
                'last_order_at' => $buyerOrders->max('created_at'),
            ];
        }, self::BUYERS);
    }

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
        return collect(self::orders($now))
            ->whereIn('status', [OrderStatus::AwaitingConfirmation->value, OrderStatus::Processing->value])
            ->sortBy('created_at')
            ->values()
            ->all();
    }

    public static function periodSummary(CarbonImmutable $now, int $days): array
    {
        $from = $now->startOfDay()->subDays($days - 1);
        $orders = self::ordersBetween($now, $from, $now);
        $sales = self::storeSalesBetween($now, $from, $now);
        $lines = [...$orders->flatMap->items, ...$sales->flatMap->items];

        return [
            'current' => self::totals($now, $from, $now),
            'previous' => self::totals($now, $from->subDays($days), $now->subDays($days)),
            'new_buyers' => self::newBuyers($now, $from, $now),
            'previous_new_buyers' => self::newBuyers($now, $from->subDays($days), $now->subDays($days)),
            'daily_revenue' => array_map(
                fn (array $day): array => ['label' => $day['date']->translatedFormat('D, j M'), 'value' => $day['online'] + $day['store']],
                self::dailySales($now->startOfDay()->subDays(max($days, 7) - 1), $now),
            ),
            'categories' => self::topCategories($lines, 5),
            'top_products' => self::topProducts($lines, 5),
            'fulfillment' => [
                'delivery' => $orders->where('fulfillment', 'delivery')->count(),
                'pickup' => $orders->where('fulfillment', 'pickup')->count(),
            ],
            'payment' => [
                'transfer' => $orders->count() + $sales->where('method', 'transfer')->count(),
                'cash' => $sales->where('method', 'cash')->count(),
            ],
        ];
    }

    public static function statusCounts(CarbonImmutable $now): array
    {
        $counts = collect(self::orders($now))->countBy('status');
        $statuses = [OrderStatus::AwaitingConfirmation, OrderStatus::Processing, OrderStatus::ReadyForPickup, OrderStatus::Shipped];

        return collect($statuses)->mapWithKeys(fn (OrderStatus $status) => [$status->value => $counts[$status->value] ?? 0])->all();
    }

    public static function recentActivity(CarbonImmutable $now, int $limit): array
    {
        $loggedTypes = [
            OrderStatus::AwaitingPayment->value => 'order',
            OrderStatus::AwaitingConfirmation->value => 'proof',
            OrderStatus::Completed->value => 'completed',
            OrderStatus::Cancelled->value => 'cancelled',
        ];
        $events = [];

        foreach (self::orders($now) as $order) {
            foreach ($order['logs'] as $log) {
                if (isset($loggedTypes[$log['status']])) {
                    $events[] = ['type' => $loggedTypes[$log['status']], 'at' => $log['at'], 'subject' => $order['buyer'], 'reference' => $order['number'], 'amount' => $order['total']];
                }
            }
        }

        foreach (self::storeSales($now) as $sale) {
            if (! $sale['cancelled']) {
                $events[] = ['type' => 'store_sale', 'at' => $sale['created_at'], 'subject' => $sale['buyer_name'], 'reference' => $sale['number'], 'amount' => $sale['total']];
            }
        }

        $restocks = collect(self::stockMovements($now))->flatten(1)->where('type', 'Barang masuk')->groupBy('at');
        foreach ($restocks as $at => $movements) {
            $events[] = ['type' => 'restock', 'at' => $at, 'subject' => null, 'reference' => null, 'amount' => null, 'count' => $movements->count()];
        }

        return collect($events)->sortByDesc('at')->take($limit)->values()->all();
    }

    public static function stockLevels(CarbonImmutable $now): array
    {
        $soldPerDay = self::soldPerDay($now);
        $sellable = array_column(self::sellableVariants(), 'id');
        $categories = array_column(self::catalog(), 'category', 'id');

        return array_map(function (array $variant) use ($soldPerDay, $sellable, $categories): array {
            $perDay = $soldPerDay[$variant['id']] ?? 0;

            return $variant + [
                'category' => $categories[$variant['product_id']],
                'sellable' => in_array($variant['id'], $sellable, true),
                'sold_per_day' => round($perDay, 3),
                'days_left' => $perDay > 0 ? (int) floor($variant['stock'] / $perDay) : null,
            ];
        }, self::variants());
    }

    public static function lowStock(CarbonImmutable $now): array
    {
        return collect(self::stockLevels($now))
            ->filter(fn (array $variant) => $variant['sellable'] && $variant['stock'] <= $variant['min_stock'])
            ->sortBy(fn (array $variant) => $variant['days_left'] ?? PHP_INT_MAX)
            ->values()
            ->all();
    }

    public static function stockMovements(CarbonImmutable $now): array
    {
        $movements = [];
        $add = function (int $variantId, string $type, int $quantity, string $at, string $note) use (&$movements): void {
            $movements[$variantId][] = compact('type', 'quantity', 'at', 'note');
        };

        foreach (self::orders($now) as $order) {
            foreach ($order['items'] as $item) {
                $add($item['variant_id'], 'Terjual online', -$item['quantity'], $order['created_at'], $order['number']);
                if ($order['status'] === OrderStatus::Cancelled->value) {
                    $add($item['variant_id'], 'Batal', $item['quantity'], end($order['logs'])['at'], $order['number']);
                }
            }
        }

        foreach (self::storeSales($now) as $sale) {
            foreach ($sale['items'] as $item) {
                $add($item['variant_id'], 'Terjual di toko', -$item['quantity'], $sale['created_at'], $sale['number']);
                if ($sale['cancelled']) {
                    $add($item['variant_id'], 'Batal', $item['quantity'], $sale['cancelled_at'], $sale['number']);
                }
            }
        }

        foreach (self::sellableVariants() as $variant) {
            for ($week = 1; $week <= 4; $week++) {
                $date = $now->startOfDay()->subWeeks($week)->setTime(9, 0);
                $quantity = max(self::QUANTITY_BY_UNIT[$variant['unit']][1] ?? 5, (int) round($variant['min_stock'] * 1.5));
                $add($variant['id'], 'Barang masuk', $quantity, $date->toIso8601String(), 'Kiriman supplier');
            }
        }

        return array_map(
            fn (array $list) => array_slice(collect($list)->sortByDesc('at')->values()->all(), 0, 12),
            $movements,
        );
    }

    private static function webImage(?string $url): ?string
    {
        return $url === null || preg_match('/\.(jpe?g|png|webp|avif)$/i', $url) ? $url : $url.'.webp';
    }

    private static function soldPerDay(CarbonImmutable $now): array
    {
        $since = $now->subDays(30)->toIso8601String();
        $sold = [];

        foreach (self::orders($now) as $order) {
            if ($order['status'] === OrderStatus::Cancelled->value || $order['created_at'] < $since) {
                continue;
            }
            foreach ($order['items'] as $item) {
                $sold[$item['variant_id']] = ($sold[$item['variant_id']] ?? 0) + $item['quantity'];
            }
        }

        foreach (self::storeSales($now) as $sale) {
            if ($sale['cancelled'] || $sale['created_at'] < $since) {
                continue;
            }
            foreach ($sale['items'] as $item) {
                $sold[$item['variant_id']] = ($sold[$item['variant_id']] ?? 0) + $item['quantity'];
            }
        }

        return array_map(fn (int $quantity) => $quantity / 30, $sold);
    }

    private static function ordersBetween(CarbonImmutable $now, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return collect(self::orders($now))
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->filter(fn (array $order): bool => self::isBetween($order['created_at'], $from, $to));
    }

    private static function storeSalesBetween(CarbonImmutable $now, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return collect(self::storeSales($now))
            ->where('cancelled', false)
            ->filter(fn (array $sale): bool => self::isBetween($sale['created_at'], $from, $to));
    }

    private static function isBetween(string $at, CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return CarbonImmutable::parse($at)->betweenIncluded($from, $to);
    }

    private static function totals(CarbonImmutable $now, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $windowStart = self::windowStart($now);
        $orders = self::ordersBetween($now, $from->max($windowStart), $to);
        $sales = self::storeSalesBetween($now, $from->max($windowStart), $to);
        $estimated = $from->lt($windowStart)
            ? array_filter(self::dailySales($from, $now), fn (array $day): bool => $day['date']->lt($windowStart) && $day['date']->lte($to))
            : [];

        return [
            'online' => $orders->sum('total') + array_sum(array_column($estimated, 'online')),
            'store' => $sales->sum('total') + array_sum(array_column($estimated, 'store')),
            'online_orders' => $orders->count() + array_sum(array_column($estimated, 'online_orders')),
            'store_notes' => $sales->count() + array_sum(array_column($estimated, 'store_notes')),
        ];
    }

    private static function newBuyers(CarbonImmutable $now, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return count(array_filter(self::BUYERS, fn (array $buyer): bool => $now->subDays($buyer[3])->betweenIncluded($from, $to)));
    }

    private static function topCategories(array $lines, int $limit): array
    {
        return self::revenueBy($lines, self::variantInfo()->map(fn (array $info) => $info['category']))
            ->sortDesc()
            ->take($limit)
            ->map(fn (int $value, string $category): array => ['label' => $category, 'value' => $value])
            ->values()
            ->all();
    }

    private static function topProducts(array $lines, int $limit): array
    {
        $info = self::variantInfo();

        return collect($lines)
            ->groupBy(fn (array $line) => $info[$line['variant_id']]['product_id'])
            ->map(fn (Collection $productLines): array => [
                'name' => $info[$productLines->first()['variant_id']]['product'],
                'image' => $info[$productLines->first()['variant_id']]['image'],
                'unit' => $productLines->first()['unit'],
                'quantity' => $productLines->sum('quantity'),
                'revenue' => $productLines->sum('subtotal'),
            ])
            ->sortByDesc('revenue')
            ->take($limit)
            ->values()
            ->all();
    }

    private static function revenueBy(array $lines, Collection $keyOf): Collection
    {
        return collect($lines)->groupBy(fn (array $line) => $keyOf[$line['variant_id']])->map(fn (Collection $group) => $group->sum('subtotal'));
    }

    private static function variantInfo(): Collection
    {
        return self::$cache['variantInfo'] ??= collect(self::catalog())
            ->flatMap(fn (array $product) => array_map(fn (array $variant) => [
                'variant_id' => $variant['id'],
                'product_id' => $product['id'],
                'product' => $product['name'],
                'category' => $product['category'],
                'image' => $product['image'],
            ], $product['variants']))
            ->keyBy('variant_id');
    }

    private static function windowStart(CarbonImmutable $now): CarbonImmutable
    {
        return $now->startOfDay()->subDays(29)->min($now->startOfMonth());
    }

    private static function generateOrders(CarbonImmutable $now): array
    {
        $orders = [];
        $fulfillment = app(FulfillmentService::class);
        $ownerCancelIndex = 0;

        for ($day = self::windowStart($now); $day->lte($now); $day = $day->addDay()) {
            $count = 3 + (int) floor(self::noise($day, 1) * 3);
            $sequence = 0;

            for ($index = 0; $index < $count; $index++) {
                $salt = 100 + $index * 17;
                $createdAt = $day->setTime(8, 0)->addMinutes((int) floor(self::noise($day, $salt) * 600));
                if ($createdAt->gt($now)) {
                    continue;
                }

                [$name, $email, $phone] = self::BUYERS[(int) floor(self::noise($day, $salt + 1) * count(self::BUYERS))];
                $isPickup = self::noise($day, $salt + 2) < 0.4;
                $items = self::pickItems($day, $salt + 3, 1 + (int) floor(self::noise($day, $salt + 4) * 3), false);
                $subtotal = array_sum(array_column($items, 'subtotal'));
                $sequence++;

                $order = [
                    'number' => 'TB-'.$day->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'buyer' => $name,
                    'buyer_email' => $email,
                    'buyer_phone' => $phone,
                    'fulfillment' => $isPickup ? 'pickup' : 'delivery',
                    'created_at' => $createdAt->toIso8601String(),
                    'payment_due_at' => $createdAt->addHours(24)->toIso8601String(),
                    'items' => $items,
                    'subtotal' => $subtotal,
                    'note' => self::noise($day, $salt + 5) < 0.3 ? 'Tolong kabari sebelum barang diantar.' : null,
                ];

                if ($isPickup) {
                    $pickupDate = $createdAt->addDays(1 + (int) floor(self::noise($day, $salt + 6) * 2));
                    $pickupDate = $pickupDate->isSunday() ? $pickupDate->addDay() : $pickupDate;
                    $order += [
                        'recipient_name' => self::noise($day, $salt + 7) < 0.3 ? 'Pak Udin (tukang)' : $name,
                        'recipient_phone' => $phone,
                        'pickup_date' => $pickupDate->toDateString(),
                        'shipping_fee' => 0,
                        'address' => null,
                        'latitude' => null,
                        'longitude' => null,
                        'distance_km' => null,
                    ];
                } else {
                    [$address, $latitude, $longitude] = self::ADDRESSES[(int) floor(self::noise($day, $salt + 8) * count(self::ADDRESSES))];
                    $quote = $fulfillment->quote($latitude, $longitude) ?? ['distance_km' => 0, 'fee' => 0, 'days' => 1];
                    $order += [
                        'recipient_name' => $name,
                        'recipient_phone' => $phone,
                        'pickup_date' => null,
                        'shipping_fee' => $quote['fee'],
                        'address' => $address,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'distance_km' => $quote['distance_km'],
                        'delivery_days' => $quote['days'],
                    ];
                }

                $order['total'] = $order['subtotal'] + $order['shipping_fee'];
                $orders[] = self::applyLifecycle($order, $createdAt, $now, $day, $salt, $ownerCancelIndex);
            }
        }

        return array_reverse($orders);
    }

    private static function applyLifecycle(array $order, CarbonImmutable $createdAt, CarbonImmutable $now, CarbonImmutable $day, int $salt, int &$ownerCancelIndex): array
    {
        $isPickup = $order['fulfillment'] === 'pickup';
        $roll = self::noise($day, $salt + 9);
        $logs = [['status' => OrderStatus::AwaitingPayment->value, 'at' => $createdAt, 'actor' => $order['buyer'], 'note' => null]];
        $uploadedAt = $createdAt->addMinutes(20 + (int) floor(self::noise($day, $salt + 10) * 150));
        $confirmedAt = $uploadedAt->addMinutes(30 + (int) floor(self::noise($day, $salt + 11) * 180));
        $handoverAt = $isPickup ? $confirmedAt->addHours(3) : $confirmedAt->addHours(8 + (int) floor(self::noise($day, $salt + 12) * 12));
        $completedAt = $isPickup
            ? CarbonImmutable::parse($order['pickup_date'])->setTime(10, 0)->addMinutes((int) floor(self::noise($day, $salt + 13) * 360))
            : $handoverAt->addHours(18 + (int) floor(self::noise($day, $salt + 13) * 30));
        $forgotten = self::noise($day, $salt + 14) < ($isPickup ? 0.25 : 0.15);
        $isRecent = $completedAt->gt($now->subDays(3));
        $completedBy = $isPickup ? self::OWNER_NAME : $order['buyer'];
        if ($forgotten && ! $isRecent) {
            $completedAt = $completedAt->addDays(2);
            $completedBy = self::OWNER_NAME;
        }
        $notPaidYet = $roll < 0.05 || ($createdAt->gt($now->subHours(24)) && $roll < 0.3);

        $order['proof'] = null;
        $order['estimated_arrival'] = null;
        $order['cancel_reason'] = null;

        if ($notPaidYet && $createdAt->addHours(24)->lte($now)) {
            $logs[] = ['status' => OrderStatus::Cancelled->value, 'at' => $createdAt->addHours(24), 'actor' => 'Sistem', 'note' => 'Batas waktu pembayaran terlewati.'];
            $order['cancel_reason'] = 'Batas waktu pembayaran terlewati.';

            return self::finishOrder($order, $logs);
        }

        if ($notPaidYet || $uploadedAt->gt($now)) {
            return self::finishOrder($order, $logs);
        }

        $order['proof'] = ['style' => (int) floor(self::noise($day, $salt + 15) * 2), 'uploaded_at' => $uploadedAt->toIso8601String(), 'amount' => $order['total']];
        $logs[] = ['status' => OrderStatus::AwaitingConfirmation->value, 'at' => $uploadedAt, 'actor' => $order['buyer'], 'note' => null];

        if ($confirmedAt->gt($now)) {
            return self::finishOrder($order, $logs);
        }

        $logs[] = ['status' => OrderStatus::Processing->value, 'at' => $confirmedAt, 'actor' => self::OWNER_NAME, 'note' => null];

        if ($roll > 0.97 && $confirmedAt->addHours(2)->lte($now)) {
            $reason = self::OWNER_CANCEL_REASONS[$ownerCancelIndex++ % count(self::OWNER_CANCEL_REASONS)];
            $logs[] = ['status' => OrderStatus::Cancelled->value, 'at' => $confirmedAt->addHours(2), 'actor' => self::OWNER_NAME, 'note' => $reason];
            $order['cancel_reason'] = $reason;

            return self::finishOrder($order, $logs);
        }

        if ($handoverAt->gt($now)) {
            return self::finishOrder($order, $logs);
        }

        if ($isPickup) {
            $logs[] = ['status' => OrderStatus::ReadyForPickup->value, 'at' => $handoverAt, 'actor' => self::OWNER_NAME, 'note' => null];
        } else {
            $order['estimated_arrival'] = $confirmedAt->addDays($order['delivery_days'])->toDateString();
            $logs[] = ['status' => OrderStatus::Shipped->value, 'at' => $handoverAt, 'actor' => self::OWNER_NAME, 'note' => null];
        }

        if (! ($forgotten && $isRecent) && $completedAt->lte($now)) {
            $logs[] = ['status' => OrderStatus::Completed->value, 'at' => $completedAt, 'actor' => $completedBy, 'note' => null];
        }

        return self::finishOrder($order, $logs);
    }

    private static function finishOrder(array $order, array $logs): array
    {
        $order['status'] = end($logs)['status'];
        $order['logs'] = array_map(fn (array $log) => ['at' => $log['at']->toIso8601String()] + $log, $logs);
        unset($order['delivery_days']);

        return $order;
    }

    private static function generateStoreSales(CarbonImmutable $now): array
    {
        $sales = [];
        $buyerNames = ['Pak Darto', 'Bu Sri', 'Mas Andi', 'Pak RT Slamet', 'Bu Wati'];

        for ($day = self::windowStart($now); $day->lte($now); $day = $day->addDay()) {
            $count = ($day->isWeekend() ? 7 : 4) + (int) floor(self::noise($day, 2) * 4);
            $sequence = 0;

            for ($index = 0; $index < $count; $index++) {
                $salt = 500 + $index * 19;
                $createdAt = $day->setTime(7, 45)->addMinutes((int) floor(self::noise($day, $salt) * 540));
                if ($createdAt->gt($now)) {
                    continue;
                }

                $items = self::pickItems($day, $salt + 1, 1 + (int) floor(self::noise($day, $salt + 2) * 3), true);
                $cancelled = self::noise($day, $salt + 3) < 0.04;
                $hasBuyer = self::noise($day, $salt + 4) < 0.4;
                $sequence++;

                $sales[] = [
                    'number' => 'TB-T-'.$day->format('Ymd').'-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                    'created_at' => $createdAt->toIso8601String(),
                    'items' => $items,
                    'total' => array_sum(array_column($items, 'subtotal')),
                    'method' => self::noise($day, $salt + 5) < 0.55 ? 'cash' : 'transfer',
                    'buyer_name' => $hasBuyer ? $buyerNames[(int) floor(self::noise($day, $salt + 6) * count($buyerNames))] : null,
                    'buyer_phone' => $hasBuyer && self::noise($day, $salt + 7) < 0.5 ? '0812'.str_pad((string) (int) floor(self::noise($day, $salt + 8) * 99999999), 8, '0', STR_PAD_LEFT) : null,
                    'note' => null,
                    'cashier' => self::OWNER_NAME,
                    'cancelled' => $cancelled,
                    'cancelled_at' => $cancelled ? $createdAt->addMinutes(15)->toIso8601String() : null,
                    'cancel_reason' => $cancelled ? 'Salah input jumlah, dibuat nota baru.' : null,
                ];
            }
        }

        return array_reverse($sales);
    }

    private static function pickItems(CarbonImmutable $day, int $salt, int $lines, bool $smallQuantity): array
    {
        $products = array_values(collect(self::sellableVariants())->groupBy('product_id')->map->values()->all());
        $items = [];

        for ($line = 0; $line < $lines; $line++) {
            $variants = $products[(int) floor(self::noise($day, $salt + $line * 3) * count($products))];
            $variant = $variants[(int) floor(self::noise($day, $salt + $line * 3 + 2) * count($variants))];
            if (isset($items[$variant['id']])) {
                continue;
            }

            [$min, $max] = self::QUANTITY_BY_UNIT[$variant['unit']] ?? [1, 4];
            $max = $smallQuantity ? max($min, (int) ceil($max / 2)) : $max;
            $quantity = $min + (int) floor(self::noise($day, $salt + $line * 3 + 1) * ($max - $min + 1));

            $items[$variant['id']] = [
                'variant_id' => $variant['id'],
                'name' => $variant['name'],
                'image' => self::variantInfo()[$variant['id']]['image'] ?? null,
                'unit' => $variant['unit'],
                'price' => $variant['price'],
                'quantity' => $quantity,
                'subtotal' => $variant['price'] * $quantity,
            ];
        }

        return array_values($items);
    }

    private static function dailySales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $windowStart = self::windowStart($to);
        $online = collect(self::orders($to))->where('status', '!=', OrderStatus::Cancelled->value)
            ->groupBy(fn (array $order) => substr($order['created_at'], 0, 10));
        $store = collect(self::storeSales($to))->where('cancelled', false)
            ->groupBy(fn (array $sale) => substr($sale['created_at'], 0, 10));
        $days = [];

        for ($date = $from->startOfDay(); $date->lte($to); $date = $date->addDay()) {
            if ($date->gte($windowStart)) {
                $key = $date->toDateString();
                $days[] = [
                    'date' => $date,
                    'online' => (int) $online->get($key, collect())->sum('total'),
                    'store' => (int) $store->get($key, collect())->sum('total'),
                    'online_orders' => $online->get($key, collect())->count(),
                    'store_notes' => $store->get($key, collect())->count(),
                ];

                continue;
            }

            $onlineOrders = 3 + (int) floor(self::noise($date, 1) * 3);
            $storeNotes = ($date->isWeekend() ? 7 : 4) + (int) floor(self::noise($date, 2) * 4);
            $days[] = [
                'date' => $date,
                'online' => self::roundToFiveHundred($onlineOrders * (450000 + self::noise($date, 3) * 600000)),
                'store' => self::roundToFiveHundred($storeNotes * (300000 + self::noise($date, 4) * 400000)),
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
