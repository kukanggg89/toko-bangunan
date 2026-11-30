<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use Closure;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderStatusService
{
    private const DEADLOCK_ATTEMPTS = 3;

    public function withLockedOrder(int $orderId, Closure $callback): mixed
    {
        return DB::transaction(function () use ($orderId, $callback): mixed {
            $order = Order::whereKey($orderId)->lockForUpdate()->firstOrFail();
            $order->setRelation('latestStatus', $order->statusLogs()->latest('id')->sharedLock()->firstOrFail());

            return $callback($order);
        }, self::DEADLOCK_ATTEMPTS);
    }

    public function transition(Order $order, OrderStatus $next, ?int $changedBy, ?string $note = null): void
    {
        if (! $order->status->canTransitionTo($next, $order->fulfillment_method)) {
            throw new RuntimeException("Status pesanan {$order->order_number} tidak bisa pindah dari {$order->status->value} ke {$next->value}.");
        }

        $order->setRelation('latestStatus', $order->statusLogs()->create([
            'status' => $next,
            'changed_by' => $changedBy,
            'note' => $note,
        ]));
    }
}
