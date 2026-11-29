<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(private OrderStatusService $statusService) {}

    public function expireOverdue(): int
    {
        $overdueIds = Order::inStatus(OrderStatus::AwaitingPayment)
            ->where('payment_due_at', '<', now())
            ->pluck('id');

        return $overdueIds->sum(fn (int $orderId): int => (int) $this->statusService->withLockedOrder(
            $orderId,
            fn (Order $order): bool => $this->expireIfOverdue($order),
        ));
    }

    public function expireIfOverdue(Order $lockedOrder): bool
    {
        if ($lockedOrder->status !== OrderStatus::AwaitingPayment || ! $lockedOrder->isPaymentOverdue()) {
            return false;
        }

        $this->cancel($lockedOrder, null);

        return true;
    }

    public function cancelByBuyer(Order $order): array
    {
        return $this->statusService->withLockedOrder($order->id, function (Order $order): array {
            if ($order->status !== OrderStatus::AwaitingPayment) {
                return ['error' => 'Pesanan hanya bisa dibatalkan selama menunggu pembayaran.'];
            }

            $this->cancel($order, $order->user_id);

            return ['ok' => true];
        });
    }

    public function confirmReceived(Order $order): array
    {
        return $this->statusService->withLockedOrder($order->id, function (Order $order): array {
            if (! in_array($order->status, [OrderStatus::Shipped, OrderStatus::ReadyForPickup], true)) {
                return ['error' => $order->isPickup()
                    ? 'Pesanan bisa ditandai sudah diambil setelah toko menyatakan siap diambil.'
                    : 'Pesanan bisa ditandai diterima setelah dikirim toko.'];
            }

            $this->statusService->transition($order, OrderStatus::Completed, $order->user_id);

            return ['ok' => true];
        });
    }

    public function reorderToCart(Order $order): array
    {
        return DB::transaction(function () use ($order): array {
            $added = [];
            $skipped = [];

            foreach ($order->items()->orderBy('id')->get() as $item) {
                $variant = ProductVariant::sellable()->withStock()->find($item->product_variant_id);
                $stock = $variant?->availableStock() ?? 0;
                if ($stock < 1) {
                    $skipped[] = $item->product_name;

                    continue;
                }

                $cartItem = CartItem::where('user_id', $order->user_id)
                    ->where('product_variant_id', $variant->id)
                    ->lockForUpdate()
                    ->first();

                CartItem::updateOrCreate(
                    ['user_id' => $order->user_id, 'product_variant_id' => $variant->id],
                    ['quantity' => min($stock, ($cartItem?->quantity ?? 0) + $item->quantity), 'edited_via_share' => false],
                );
                $added[] = $item->product_name;
            }

            return ['added' => $added, 'skipped' => $skipped];
        }, 3);
    }

    private function cancel(Order $lockedOrder, ?int $changedBy): void
    {
        $this->statusService->transition($lockedOrder, OrderStatus::Cancelled, $changedBy);

        foreach ($lockedOrder->items()->get() as $item) {
            $lockedOrder->stockMovements()->create([
                'product_variant_id' => $item->product_variant_id,
                'type' => 'cancellation',
                'quantity' => $item->quantity,
            ]);
        }
    }
}
