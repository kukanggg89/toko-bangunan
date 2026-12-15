<?php

namespace App\Services\Owner;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusLog;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\StoreSale;
use App\Models\StoreSaleItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OwnerDashboardService
{
    private const PAID_STATUSES = ['processing', 'shipped', 'ready_for_pickup', 'completed'];

    private ?array $linesCache = null;

    public function summary(CarbonImmutable $now, int $days): array
    {
        $from = $now->startOfDay()->subDays($days - 1);
        $orders = $this->paidOrders($from, $now);
        $sales = $this->storeSales($from, $now);

        return [
            'current' => $this->totals($from, $now),
            'previous' => $this->totals($from->subDays($days), $now->subDays($days)),
            'new_buyers' => $this->newBuyers($from, $now),
            'previous_new_buyers' => $this->newBuyers($from->subDays($days), $now->subDays($days)),
            'daily_revenue' => $this->dailyRevenue($now, max($days, 7)),
            'categories' => $this->topCategories($from, $now),
            'top_products' => $this->topProducts($from, $now),
            'fulfillment' => [
                'delivery' => (clone $orders)->where('fulfillment_method', 'delivery')->count(),
                'pickup' => (clone $orders)->where('fulfillment_method', 'pickup')->count(),
            ],
            'payment' => [
                'transfer' => (clone $orders)->count() + (clone $sales)->where('payment_method', 'transfer')->count(),
                'cash' => (clone $sales)->where('payment_method', 'cash')->count(),
            ],
        ];
    }

    public function statusCounts(): array
    {
        $counts = DB::table('order_status_logs')
            ->whereIn('id', DB::table('order_status_logs')->selectRaw('max(id)')->groupBy('order_id'))
            ->groupBy('status')
            ->selectRaw('status, count(*) as total')
            ->pluck('total', 'status');

        $statuses = [OrderStatus::AwaitingConfirmation, OrderStatus::Processing, OrderStatus::ReadyForPickup, OrderStatus::Shipped];

        return collect($statuses)->mapWithKeys(fn (OrderStatus $status) => [$status->value => (int) ($counts[$status->value] ?? 0)])->all();
    }

    public function lowStock(int $limit): array
    {
        $query = ProductVariant::query()
            ->sellable()
            ->withStock()
            ->with(['product', 'brand', 'unit'])
            ->whereRaw('(select coalesce(sum(quantity), 0) from stock_movements where stock_movements.product_variant_id = product_variants.id) <= product_variants.min_stock');

        $count = (clone $query)->count();
        $variants = $query->get();
        $sold = $this->soldLast30Days($variants->pluck('id')->all());

        $items = $variants->map(function (ProductVariant $variant) use ($sold): array {
            $perDay = ($sold[$variant->id] ?? 0) / 30;
            $stock = (int) $variant->stock;

            return [
                'name' => OwnerPresenter::variantName($variant),
                'stock' => $stock,
                'unit' => $variant->unit->name,
                'min_stock' => $variant->min_stock,
                'days_left' => $perDay > 0 ? (int) floor(max(0, $stock) / $perDay) : null,
            ];
        })->sortBy(fn (array $item) => $item['days_left'] ?? PHP_INT_MAX)->values();

        return ['items' => $items->take($limit)->all(), 'count' => $count];
    }

    public function buyerCount(): int
    {
        return User::where('role', 'buyer')->count();
    }

    public function recentActivity(int $limit): array
    {
        $loggedTypes = [
            OrderStatus::AwaitingPayment->value => 'order',
            OrderStatus::AwaitingConfirmation->value => 'proof',
            OrderStatus::Completed->value => 'completed',
            OrderStatus::Cancelled->value => 'cancelled',
        ];

        $events = OrderStatusLog::query()
            ->whereIn('status', array_keys($loggedTypes))
            ->with(['order.user', 'order.items'])
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (OrderStatusLog $log): array => [
                'type' => $loggedTypes[$log->status->value],
                'at' => $log->created_at->toIso8601String(),
                'subject' => $log->order->user?->name ?? 'Pembeli dihapus',
                'reference' => $log->order->order_number,
                'amount' => $log->order->total,
            ])
            ->all();

        $events = [...$events, ...StoreSale::query()
            ->whereNull('cancelled_at')
            ->with('items')
            ->latest('id')
            ->limit(30)
            ->get()
            ->map(fn (StoreSale $sale): array => [
                'type' => 'store_sale',
                'at' => $sale->created_at->toIso8601String(),
                'subject' => $sale->customer_name,
                'reference' => $sale->sale_number,
                'amount' => $sale->items->sum(fn ($item): int => $item->price * $item->quantity),
            ])
            ->all()];

        $restocks = StockMovement::query()
            ->where('type', 'stock_in')
            ->groupBy('created_at', 'created_by', 'note')
            ->selectRaw('created_at, count(distinct product_variant_id) as variants')
            ->latest('created_at')
            ->limit(30)
            ->get()
            ->map(fn ($movement): array => [
                'type' => 'restock',
                'at' => CarbonImmutable::parse($movement->created_at)->toIso8601String(),
                'subject' => null,
                'reference' => null,
                'amount' => null,
                'count' => (int) $movement->variants,
            ])
            ->all();

        return collect([...$events, ...$restocks])->sortByDesc('at')->take($limit)->values()->all();
    }

    public function salesSeries(CarbonImmutable $now): array
    {
        $daily = $this->dailyTotals($now->startOfDay()->subDays(29), $now);
        $currentMonth = $now->startOfMonth();
        $monthly = $this->monthlyTotals($currentMonth->subMonths(12), $currentMonth->subSecond());

        return [
            '7d' => $this->dailySeries(array_slice($daily, -7), 'D j'),
            '30d' => $this->dailySeries($daily, 'j M'),
            '12m' => [
                'labels' => array_map(fn (array $month) => $month['date']->translatedFormat('M'), $monthly),
                'titles' => array_map(fn (array $month) => $month['date']->translatedFormat('F Y'), $monthly),
                'online' => array_column($monthly, 'online'),
                'store' => array_column($monthly, 'store'),
            ],
        ];
    }

    private function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return Order::query()
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereHas('latestStatus', fn (Builder $query) => $query->whereIn('status', self::PAID_STATUSES));
    }

    private function storeSales(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return StoreSale::query()
            ->whereNull('cancelled_at')
            ->whereBetween('created_at', [$from, $to]);
    }

    private function totals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = $this->paidOrders($from, $to);
        $sales = $this->storeSales($from, $to);

        $onlineItems = (int) OrderItem::query()
            ->whereHas('order', fn (Builder $query) => $query
                ->whereBetween('orders.created_at', [$from, $to])
                ->whereHas('latestStatus', fn (Builder $status) => $status->whereIn('status', self::PAID_STATUSES)))
            ->sum(DB::raw('price * quantity'));
        $storeItems = (int) StoreSaleItem::query()
            ->whereHas('storeSale', fn (Builder $query) => $query->whereNull('cancelled_at')->whereBetween('created_at', [$from, $to]))
            ->sum(DB::raw('price * quantity'));

        return [
            'online' => $onlineItems + (int) (clone $orders)->sum('shipping_fee'),
            'store' => $storeItems,
            'online_orders' => (clone $orders)->count(),
            'store_notes' => (clone $sales)->count(),
        ];
    }

    private function newBuyers(CarbonImmutable $from, CarbonImmutable $to): int
    {
        return User::where('role', 'buyer')->whereBetween('created_at', [$from, $to])->count();
    }

    private function dailyRevenue(CarbonImmutable $now, int $days): array
    {
        return array_map(
            fn (array $day): array => ['label' => $day['date']->translatedFormat('D, j M'), 'value' => $day['online'] + $day['store']],
            $this->dailyTotals($now->startOfDay()->subDays($days - 1), $now),
        );
    }

    private function dailyTotals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $online = $this->revenueByDay('online', $from, $to);
        $store = $this->revenueByDay('store', $from, $to);
        $days = [];

        for ($date = $from->startOfDay(); $date->lte($to); $date = $date->addDay()) {
            $key = $date->toDateString();
            $days[] = [
                'date' => $date,
                'online' => $online[$key] ?? 0,
                'store' => $store[$key] ?? 0,
            ];
        }

        return $days;
    }

    private function monthlyTotals(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $online = $this->revenueByMonth('online', $from, $to);
        $store = $this->revenueByMonth('store', $from, $to);
        $months = [];

        for ($date = $from->startOfMonth(); $date->lte($to); $date = $date->addMonth()) {
            $key = $date->format('Y-m');
            $months[] = [
                'date' => $date,
                'online' => $online[$key] ?? 0,
                'store' => $store[$key] ?? 0,
            ];
        }

        return $months;
    }

    private function revenueByDay(string $channel, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->revenueGrouped($channel, $from, $to, 'date(%s.created_at)');
    }

    private function revenueByMonth(string $channel, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $format = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', %s.created_at)"
            : "date_format(%s.created_at, '%Y-%m')";

        return $this->revenueGrouped($channel, $from, $to, $format);
    }

    private function revenueGrouped(string $channel, CarbonImmutable $from, CarbonImmutable $to, string $format): array
    {
        if ($channel === 'online') {
            $items = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
                ->whereIn('latest_logs.status', self::PAID_STATUSES)
                ->whereBetween('orders.created_at', [$from, $to])
                ->groupByRaw(str_replace('%s', 'orders', $format))
                ->selectRaw(str_replace('%s', 'orders', $format).' as bucket, sum(order_items.price * order_items.quantity) as total')
                ->pluck('total', 'bucket');
            $shipping = DB::table('orders')
                ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
                ->whereIn('latest_logs.status', self::PAID_STATUSES)
                ->whereBetween('orders.created_at', [$from, $to])
                ->groupByRaw(str_replace('%s', 'orders', $format))
                ->selectRaw(str_replace('%s', 'orders', $format).' as bucket, sum(orders.shipping_fee) as total')
                ->pluck('total', 'bucket');

            $result = [];
            foreach ($items as $bucket => $total) {
                $result[$bucket] = (int) $total + (int) ($shipping[$bucket] ?? 0);
            }
            foreach ($shipping as $bucket => $total) {
                $result[$bucket] ??= (int) $total;
            }

            return $result;
        }

        return DB::table('store_sale_items')
            ->join('store_sales', 'store_sales.id', '=', 'store_sale_items.store_sale_id')
            ->whereNull('store_sales.cancelled_at')
            ->whereBetween('store_sales.created_at', [$from, $to])
            ->groupByRaw(str_replace('%s', 'store_sales', $format))
            ->selectRaw(str_replace('%s', 'store_sales', $format).' as bucket, sum(store_sale_items.price * store_sale_items.quantity) as total')
            ->pluck('total', 'bucket')
            ->map(fn ($total): int => (int) $total)
            ->all();
    }

    private function lines(CarbonImmutable $from, CarbonImmutable $to): array
    {
        if ($this->linesCache !== null) {
            return $this->linesCache;
        }

        $select = [
            'categories.name as category',
            'products.id as product_id',
            'products.name as product_name',
            'units.name as unit',
            DB::raw('sum(%s.price * %s.quantity) as revenue'),
            DB::raw('sum(%s.quantity) as quantity'),
            DB::raw('(select path from product_images where product_images.product_id = products.id order by sort_order limit 1) as image_path'),
        ];

        $online = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->join('units', 'units.id', '=', 'product_variants.unit_id')
            ->whereIn('latest_logs.status', self::PAID_STATUSES)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('categories.name', 'products.id', 'products.name', 'units.name')
            ->select(array_map(fn ($column) => is_string($column) ? $column : DB::raw(sprintf($column->getValue(DB::connection()->getQueryGrammar()), 'order_items', 'order_items')), $select))
            ->get();

        $store = DB::table('store_sale_items')
            ->join('store_sales', 'store_sales.id', '=', 'store_sale_items.store_sale_id')
            ->join('product_variants', 'product_variants.id', '=', 'store_sale_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->join('units', 'units.id', '=', 'product_variants.unit_id')
            ->whereNull('store_sales.cancelled_at')
            ->whereBetween('store_sales.created_at', [$from, $to])
            ->groupBy('categories.name', 'products.id', 'products.name', 'units.name')
            ->select(array_map(fn ($column) => is_string($column) ? $column : DB::raw(sprintf($column->getValue(DB::connection()->getQueryGrammar()), 'store_sale_items', 'store_sale_items')), $select))
            ->get();

        return $this->linesCache = [...$online->all(), ...$store->all()];
    }

    private function topCategories(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $totals = [];
        foreach ($this->lines($from, $to) as $line) {
            $totals[$line->category] = ($totals[$line->category] ?? 0) + (int) $line->revenue;
        }
        arsort($totals);

        return collect($totals)->take(5)->map(fn (int $value, string $label): array => ['label' => $label, 'value' => $value])->values()->all();
    }

    private function topProducts(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $products = [];
        foreach ($this->lines($from, $to) as $line) {
            $products[$line->product_id] ??= [
                'name' => $line->product_name,
                'image' => $line->image_path === null ? null : OwnerPresenter::webImage(Storage::disk('public')->url($line->image_path)),
                'unit' => $line->unit,
                'quantity' => 0,
                'revenue' => 0,
            ];
            $products[$line->product_id]['quantity'] += (int) $line->quantity;
            $products[$line->product_id]['revenue'] += (int) $line->revenue;
        }

        return collect($products)->sortByDesc('revenue')->take(5)->values()->all();
    }

    private function soldLast30Days(array $variantIds): array
    {
        if ($variantIds === []) {
            return [];
        }

        $since = CarbonImmutable::now()->subDays(30);
        $online = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('order_status_logs as latest_logs', 'latest_logs.id', '=', DB::raw('(select max(id) from order_status_logs where order_status_logs.order_id = orders.id)'))
            ->whereIn('latest_logs.status', self::PAID_STATUSES)
            ->where('orders.created_at', '>=', $since)
            ->whereIn('order_items.product_variant_id', $variantIds)
            ->groupBy('order_items.product_variant_id')
            ->selectRaw('order_items.product_variant_id, sum(order_items.quantity) as quantity')
            ->pluck('quantity', 'product_variant_id');
        $store = DB::table('store_sale_items')
            ->join('store_sales', 'store_sales.id', '=', 'store_sale_items.store_sale_id')
            ->whereNull('store_sales.cancelled_at')
            ->where('store_sales.created_at', '>=', $since)
            ->whereIn('store_sale_items.product_variant_id', $variantIds)
            ->groupBy('store_sale_items.product_variant_id')
            ->selectRaw('store_sale_items.product_variant_id, sum(store_sale_items.quantity) as quantity')
            ->pluck('quantity', 'product_variant_id');

        $result = [];
        foreach ($variantIds as $id) {
            $result[$id] = (int) ($online[$id] ?? 0) + (int) ($store[$id] ?? 0);
        }

        return $result;
    }

    private function dailySeries(array $days, string $labelFormat): array
    {
        return [
            'labels' => array_map(fn (array $day) => $day['date']->translatedFormat($labelFormat), $days),
            'titles' => array_map(fn (array $day) => $day['date']->translatedFormat('l, j F Y'), $days),
            'online' => array_column($days, 'online'),
            'store' => array_column($days, 'store'),
        ];
    }
}
