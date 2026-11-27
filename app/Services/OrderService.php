<?php

namespace App\Services;

use App\Data\DemoStore;
use App\Enums\OrderStatus;
use App\Support\ProductCatalog;
use Carbon\Carbon;

class OrderService
{
    public function __construct(
        private DemoStore $store,
        private StockService $stockService,
        private OrderStatusService $statusService,
    ) {}

    public function expireOverdueOrders(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $hasOverdue = array_filter($this->store->read()['orders'], fn (array $order): bool => $this->isOverdue($order, $now));
        if ($hasOverdue === []) {
            return 0;
        }

        return $this->store->transaction(function (array &$data) use ($now): int {
            $expiredCount = 0;

            foreach ($data['orders'] as $index => $order) {
                if (! $this->isOverdue($order, $now)) {
                    continue;
                }

                $data['orders'][$index]['cancelled_by'] = 'system';
                $data['orders'][$index]['cancel_reason'] = 'Batas waktu pembayaran terlewati.';
                $this->statusService->transition(
                    $data,
                    $index,
                    OrderStatus::Cancelled,
                    null,
                    'Dibatalkan otomatis karena batas waktu pembayaran terlewati.',
                );
                $this->stockService->restoreForOrder(
                    $data,
                    $this->itemsOfOrder($data, (int) $order['id']),
                    (int) $order['id'],
                    null,
                    'Pengembalian stok otomatis pesanan kedaluwarsa '.$order['order_number'],
                );
                $expiredCount++;
            }

            return $expiredCount;
        });
    }

    public function createFromCart(int $userId, array $input, string $idempotencyKey, ?array $directItem = null): array
    {
        return $this->store->transaction(function (array &$data) use ($userId, $input, $idempotencyKey, $directItem): array {
            if ($idempotencyKey !== '' && isset($data['idempotency_keys'][$idempotencyKey])) {
                return ['order_number' => $data['idempotency_keys'][$idempotencyKey]];
            }

            $cartItems = $directItem !== null ? [$directItem] : $this->cartItemsOf($data, $userId);
            if ($cartItems === []) {
                return ['error' => 'Keranjang belanja masih kosong.'];
            }

            $shortages = $this->stockService->findShortages($data['products'], $cartItems);
            if ($shortages !== []) {
                return ['error' => 'Stok tidak mencukupi untuk: '.$this->describeShortages($shortages).'.'];
            }

            $zone = $this->findActiveZone($data['shipping_zones'], (int) $input['shipping_zone_id']);
            if ($zone === null) {
                return ['error' => 'Zona pengiriman tidak tersedia. Pilih zona dalam area layanan kota.'];
            }

            $now = Carbon::now('Asia/Jakarta');
            $orderId = $this->store->nextId($data['orders']);
            $orderNumber = 'TB-'.$now->format('Ymd').'-'.str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
            $lines = $this->buildOrderLines($cartItems, $data['products']);

            $this->stockService->deductForOrder($data, $lines, $orderId, $orderNumber, $userId);

            $data['orders'][] = $this->buildOrder($data, $orderId, $orderNumber, $userId, $input, $zone, $lines, $now);
            $this->recordOrderDetails($data, $orderId, $userId, $lines, $now);

            if (! empty($input['save_address'])) {
                $this->saveAddress($data, $userId, (int) $zone['id'], $input);
            }

            if ($directItem === null) {
                $data['cart_items'] = array_values(array_filter(
                    $data['cart_items'],
                    fn (array $item): bool => (int) $item['user_id'] !== $userId,
                ));
            }

            if ($idempotencyKey !== '') {
                $data['idempotency_keys'][$idempotencyKey] = $orderNumber;
            }

            return ['order_number' => $orderNumber];
        });
    }

    public function cancelByBuyer(string $orderNumber, int $userId): array
    {
        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId): array {
            $orderIndex = $this->findBuyerOrderIndex($data['orders'], $orderNumber, $userId);
            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $order = $data['orders'][$orderIndex];
            if ($order['status'] !== OrderStatus::AwaitingPayment->value) {
                return ['error' => 'Pesanan hanya dapat dibatalkan saat berstatus Menunggu Pembayaran.'];
            }

            $data['orders'][$orderIndex]['cancelled_by'] = 'buyer';
            $data['orders'][$orderIndex]['cancel_reason'] = 'Dibatalkan oleh pembeli sebelum pembayaran.';
            $this->statusService->transition(
                $data,
                $orderIndex,
                OrderStatus::Cancelled,
                $userId,
                'Pembeli membatalkan pesanan sebelum pembayaran.',
            );
            $this->stockService->restoreForOrder(
                $data,
                $this->itemsOfOrder($data, (int) $order['id']),
                (int) $order['id'],
                $userId,
                'Pengembalian stok pembatalan pembeli '.$order['order_number'],
            );

            return ['ok' => true];
        });
    }

    public function confirmReceivedByBuyer(string $orderNumber, int $userId): array
    {
        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId): array {
            $orderIndex = $this->findBuyerOrderIndex($data['orders'], $orderNumber, $userId);
            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $order = $data['orders'][$orderIndex];
            if ($order['status'] !== OrderStatus::Shipped->value) {
                return ['error' => 'Pesanan hanya bisa ditandai diterima saat berstatus Dikirim.'];
            }

            $this->statusService->transition(
                $data,
                $orderIndex,
                OrderStatus::Completed,
                $userId,
                'Pembeli mengonfirmasi barang telah diterima.',
            );
            $this->markShipmentDelivered($data, (int) $order['id']);

            return ['ok' => true];
        });
    }

    public function reorderToCart(string $orderNumber, int $userId): array
    {
        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId): array {
            $orderIndex = $this->findBuyerOrderIndex($data['orders'], $orderNumber, $userId);
            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $productsById = array_column($data['products'], null, 'id');
            $added = 0;
            $skipped = [];

            foreach ($this->itemsOfOrder($data, (int) $data['orders'][$orderIndex]['id']) as $item) {
                $product = $productsById[(int) $item['product_id']] ?? null;
                if (! $product || empty($product['is_active']) || (int) $product['stock'] < 1) {
                    $skipped[] = $item['product_name'];

                    continue;
                }

                $this->addToCartWithinStock($data, $userId, $product, (int) $item['quantity']);
                $added++;
            }

            return ['added' => $added, 'skipped' => $skipped];
        });
    }

    public function findBuyerOrderIndex(array $orders, string $orderNumber, int $userId): ?int
    {
        foreach ($orders as $index => $order) {
            if ($order['order_number'] === $orderNumber && (int) $order['user_id'] === $userId) {
                return $index;
            }
        }

        return null;
    }

    private function isOverdue(array $order, Carbon $now): bool
    {
        return $order['status'] === OrderStatus::AwaitingPayment->value
            && $now->greaterThan(Carbon::parse($order['payment_due_at']));
    }

    private function itemsOfOrder(array $data, int $orderId): array
    {
        return array_values(array_filter(
            $data['order_items'],
            fn (array $item): bool => (int) $item['order_id'] === $orderId,
        ));
    }

    private function cartItemsOf(array $data, int $userId): array
    {
        return array_values(array_filter(
            $data['cart_items'],
            fn (array $item): bool => (int) $item['user_id'] === $userId,
        ));
    }

    private function describeShortages(array $shortages): string
    {
        return implode('; ', array_map(
            fn (array $row): string => "{$row['name']} (diminta {$row['requested']}, tersisa {$row['available']} {$row['unit']})",
            $shortages,
        ));
    }

    private function findActiveZone(array $zones, int $zoneId): ?array
    {
        foreach ($zones as $zone) {
            if ((int) $zone['id'] === $zoneId && ! empty($zone['is_active'])) {
                return $zone;
            }
        }

        return null;
    }

    private function buildOrderLines(array $cartItems, array $products): array
    {
        $productsById = array_column($products, null, 'id');

        return array_map(function (array $cartItem) use ($productsById): array {
            $product = $productsById[(int) $cartItem['product_id']];
            $quantity = (int) $cartItem['quantity'];

            return [
                'product_id' => (int) $product['id'],
                'product_name' => $product['name'],
                'product_type' => ProductCatalog::title($product),
                'variant_label' => ProductCatalog::variantLabel($product),
                'unit' => $product['unit'],
                'price' => (int) $product['price'],
                'quantity' => $quantity,
                'subtotal' => (int) $product['price'] * $quantity,
            ];
        }, $cartItems);
    }

    private function buildOrder(array $data, int $orderId, string $orderNumber, int $userId, array $input, array $zone, array $lines, Carbon $now): array
    {
        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $shippingFee = (int) $zone['fee'];
        $deadlineHours = max(1, (int) ($data['settings']['payment_deadline_hours'] ?? 24));
        $addressNotes = trim((string) ($input['address_notes'] ?? ''));

        return [
            'id' => $orderId,
            'order_number' => $orderNumber,
            'user_id' => $userId,
            'status' => OrderStatus::AwaitingPayment->value,
            'recipient_name' => trim((string) $input['recipient_name']),
            'recipient_phone' => trim((string) $input['recipient_phone']),
            'shipping_address' => trim((string) $input['street']).($addressNotes !== '' ? ' ('.$addressNotes.')' : ''),
            'shipping_zone_name' => $zone['name'],
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
            'note' => trim((string) ($input['note'] ?? '')) ?: null,
            'payment_due_at' => $now->copy()->addHours($deadlineHours)->toIso8601String(),
            'cancelled_by' => null,
            'cancel_reason' => null,
            'cancelled_at' => null,
            'completed_at' => null,
            'created_at' => $now->toIso8601String(),
            'updated_at' => $now->toIso8601String(),
        ];
    }

    private function recordOrderDetails(array &$data, int $orderId, int $userId, array $lines, Carbon $now): void
    {
        foreach ($lines as $line) {
            $data['order_items'][] = array_merge(
                ['id' => $this->store->nextId($data['order_items']), 'order_id' => $orderId],
                $line,
            );
        }

        $data['shipments'][] = [
            'id' => $this->store->nextId($data['shipments']),
            'order_id' => $orderId,
            'status' => 'disiapkan',
            'driver_name' => null,
            'vehicle_note' => 'Armada Toko',
            'estimated_arrival' => null,
            'shipped_at' => null,
            'delivered_at' => null,
            'notes' => 'Menunggu konfirmasi pembayaran.',
        ];

        $data['order_status_logs'][] = [
            'id' => $this->store->nextId($data['order_status_logs']),
            'order_id' => $orderId,
            'from_status' => null,
            'to_status' => OrderStatus::AwaitingPayment->value,
            'changed_by' => $userId,
            'note' => 'Pesanan dibuat oleh pembeli.',
            'created_at' => $now->toIso8601String(),
        ];
    }

    private function saveAddress(array &$data, int $userId, int $zoneId, array $input): void
    {
        $data['addresses'][] = [
            'id' => $this->store->nextId($data['addresses']),
            'user_id' => $userId,
            'shipping_zone_id' => $zoneId,
            'label' => trim((string) ($input['address_label'] ?? '')) ?: 'Alamat Baru',
            'recipient_name' => trim((string) $input['recipient_name']),
            'phone' => trim((string) $input['recipient_phone']),
            'street' => trim((string) $input['street']),
            'notes' => trim((string) ($input['address_notes'] ?? '')) ?: null,
            'is_default' => false,
        ];
    }

    private function markShipmentDelivered(array &$data, int $orderId): void
    {
        foreach ($data['shipments'] as $index => $shipment) {
            if ((int) $shipment['order_id'] === $orderId) {
                $data['shipments'][$index]['status'] = 'diterima';
                $data['shipments'][$index]['delivered_at'] = Carbon::now('Asia/Jakarta')->toIso8601String();

                return;
            }
        }
    }

    private function addToCartWithinStock(array &$data, int $userId, array $product, int $quantity): void
    {
        $stock = (int) $product['stock'];

        foreach ($data['cart_items'] as $index => $cartItem) {
            if ((int) $cartItem['user_id'] === $userId && (int) $cartItem['product_id'] === (int) $product['id']) {
                $data['cart_items'][$index]['quantity'] = min($stock, (int) $cartItem['quantity'] + min($quantity, $stock));

                return;
            }
        }

        $data['cart_items'][] = [
            'id' => $this->store->nextId($data['cart_items']),
            'user_id' => $userId,
            'product_id' => (int) $product['id'],
            'quantity' => min($quantity, $stock),
        ];
    }
}
