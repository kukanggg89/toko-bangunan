<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Collection;

class OrderQueryService
{
    public function listForUser(int $userId, ?OrderStatus $status): Collection
    {
        return Order::where('user_id', $userId)
            ->when($status, fn ($query) => $query->inStatus($status))
            ->with(['latestStatus', 'items.productVariant.product.images' => fn ($images) => $images->orderBy('sort_order')])
            ->latest('id')
            ->get();
    }

    public function detail(Order $order): Order
    {
        return $order->load([
            'latestStatus',
            'items.productVariant.product.images' => fn ($images) => $images->orderBy('sort_order'),
            'payments' => fn ($payments) => $payments->latest('id'),
            'statusLogs' => fn ($logs) => $logs->latest('id'),
        ]);
    }
}
