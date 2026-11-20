<?php

namespace App\Services;

use App\Data\DemoStore;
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

        return $this->store->transaction(function (array &$data) use ($now): int {
            $expiredCount = 0;

            foreach ($data['orders'] as $index => $order) {
                if ($order['status'] !== 'menunggu_pembayaran') {
                    continue;
                }

                $due = Carbon::parse($order['payment_due_at']);
                if ($now->lessThanOrEqualTo($due)) {
                    continue;
                }

                $items = array_values(array_filter(
                    $data['order_items'],
                    fn (array $item): bool => (int) $item['order_id'] === (int) $order['id'],
                ));

                $data['orders'][$index]['cancelled_by'] = 'system';
                $data['orders'][$index]['cancel_reason'] = 'Batas waktu pembayaran terlewati.';
                $this->statusService->transition(
                    $data,
                    $index,
                    'dibatalkan',
                    null,
                    'Dibatalkan otomatis karena batas waktu pembayaran terlewati.',
                );
                $this->stockService->restoreForOrder(
                    $data,
                    $items,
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
        $this->expireOverdueOrders();

        return $this->store->transaction(function (array &$data) use ($userId, $input, $idempotencyKey, $directItem): array {
            if ($idempotencyKey !== '' && isset($data['idempotency_keys'][$idempotencyKey])) {
                return ['order_number' => $data['idempotency_keys'][$idempotencyKey]];
            }

            $userCart = $directItem !== null ? [$directItem] : array_values(array_filter(
                $data['cart_items'],
                fn (array $item): bool => (int) $item['user_id'] === $userId,
            ));

            if ($userCart === []) {
                return ['error' => 'Keranjang belanja masih kosong.'];
            }

            $shortages = $this->stockService->findShortages($data['products'], $userCart);
            if ($shortages !== []) {
                $details = array_map(
                    fn (array $row): string => "{$row['name']} (diminta {$row['requested']}, tersisa {$row['available']} {$row['unit']})",
                    $shortages,
                );

                return ['error' => 'Stok tidak mencukupi untuk: '.implode('; ', $details).'.'];
            }

            $zone = null;
            foreach ($data['shipping_zones'] as $candidate) {
                if ((int) $candidate['id'] === (int) $input['shipping_zone_id'] && ! empty($candidate['is_active'])) {
                    $zone = $candidate;
                    break;
                }
            }

            if ($zone === null) {
                return ['error' => 'Zona pengiriman tidak tersedia. Pilih zona dalam area layanan kota.'];
            }

            $productsById = [];
            foreach ($data['products'] as $product) {
                $productsById[(int) $product['id']] = $product;
            }

            $now = Carbon::now('Asia/Jakarta');
            $orderId = $this->store->nextId($data['orders']);
            $sequence = str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
            $orderNumber = 'TB-'.$now->format('Ymd').'-'.$sequence;

            $subtotal = 0;
            $preparedItems = [];
            foreach ($userCart as $cartItem) {
                $product = $productsById[(int) $cartItem['product_id']];
                $qty = (int) $cartItem['quantity'];
                $lineSubtotal = (int) $product['price'] * $qty;
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product_id' => (int) $product['id'],
                    'product_name' => $product['name'],
                    'product_type' => ProductCatalog::title($product),
                    'variant_label' => ProductCatalog::variantLabel($product),
                    'unit' => $product['unit'],
                    'price' => (int) $product['price'],
                    'quantity' => $qty,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $this->stockService->deductForOrder($data, $preparedItems, $orderId, $orderNumber, $userId);

            $shippingFee = (int) $zone['fee'];
            $deadlineHours = max(1, (int) ($data['settings']['payment_deadline_hours'] ?? 24));
            $addressNotes = trim((string) ($input['address_notes'] ?? ''));
            $fullAddress = trim((string) $input['street']).($addressNotes !== '' ? ' ('.$addressNotes.')' : '');

            $order = [
                'id' => $orderId,
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'status' => 'menunggu_pembayaran',
                'recipient_name' => trim((string) $input['recipient_name']),
                'recipient_phone' => trim((string) $input['recipient_phone']),
                'shipping_address' => $fullAddress,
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

            $data['orders'][] = $order;

            foreach ($preparedItems as $line) {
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
                'to_status' => 'menunggu_pembayaran',
                'changed_by' => $userId,
                'note' => 'Pesanan dibuat oleh pembeli.',
                'created_at' => $now->toIso8601String(),
            ];

            if (! empty($input['save_address'])) {
                $data['addresses'][] = [
                    'id' => $this->store->nextId($data['addresses']),
                    'user_id' => $userId,
                    'shipping_zone_id' => (int) $zone['id'],
                    'label' => trim((string) ($input['address_label'] ?? '')) ?: 'Alamat Baru',
                    'recipient_name' => trim((string) $input['recipient_name']),
                    'phone' => trim((string) $input['recipient_phone']),
                    'street' => trim((string) $input['street']),
                    'notes' => $addressNotes ?: null,
                    'is_default' => false,
                ];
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
        $this->expireOverdueOrders();

        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId): array {
            $orderIndex = $this->findBuyerOrderIndex($data['orders'], $orderNumber, $userId);
            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $order = $data['orders'][$orderIndex];
            if ($order['status'] !== 'menunggu_pembayaran') {
                return ['error' => 'Pesanan hanya dapat dibatalkan saat berstatus Menunggu Pembayaran.'];
            }

            $items = array_values(array_filter(
                $data['order_items'],
                fn (array $item): bool => (int) $item['order_id'] === (int) $order['id'],
            ));

            $data['orders'][$orderIndex]['cancelled_by'] = 'buyer';
            $data['orders'][$orderIndex]['cancel_reason'] = 'Dibatalkan oleh pembeli sebelum pembayaran.';
            $this->statusService->transition(
                $data,
                $orderIndex,
                'dibatalkan',
                $userId,
                'Pembeli membatalkan pesanan sebelum pembayaran.',
            );
            $this->stockService->restoreForOrder(
                $data,
                $items,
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
            if ($order['status'] !== 'dikirim') {
                return ['error' => 'Pesanan hanya bisa ditandai diterima saat berstatus Dikirim.'];
            }

            $now = Carbon::now('Asia/Jakarta')->toIso8601String();
            $this->statusService->transition(
                $data,
                $orderIndex,
                'selesai',
                $userId,
                'Pembeli mengonfirmasi barang telah diterima.',
            );

            foreach ($data['shipments'] as $sIndex => $shipment) {
                if ((int) $shipment['order_id'] === (int) $order['id']) {
                    $data['shipments'][$sIndex]['status'] = 'diterima';
                    $data['shipments'][$sIndex]['delivered_at'] = $now;
                    break;
                }
            }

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

            $orderId = (int) $data['orders'][$orderIndex]['id'];
            $items = array_values(array_filter(
                $data['order_items'],
                fn (array $item): bool => (int) $item['order_id'] === $orderId,
            ));

            $productsById = [];
            foreach ($data['products'] as $product) {
                $productsById[(int) $product['id']] = $product;
            }

            $added = 0;
            $skipped = [];
            foreach ($items as $item) {
                $product = $productsById[(int) $item['product_id']] ?? null;
                if (! $product || empty($product['is_active']) || (int) $product['stock'] < 1) {
                    $skipped[] = $item['product_name'];
                    continue;
                }

                $existingIndex = null;
                foreach ($data['cart_items'] as $cIdx => $cartItem) {
                    if ((int) $cartItem['user_id'] === $userId && (int) $cartItem['product_id'] === (int) $product['id']) {
                        $existingIndex = $cIdx;
                        break;
                    }
                }

                $qtyToAdd = min((int) $item['quantity'], (int) $product['stock']);
                if ($existingIndex !== null) {
                    $newQty = min((int) $product['stock'], (int) $data['cart_items'][$existingIndex]['quantity'] + $qtyToAdd);
                    $data['cart_items'][$existingIndex]['quantity'] = $newQty;
                } else {
                    $data['cart_items'][] = [
                        'id' => $this->store->nextId($data['cart_items']),
                        'user_id' => $userId,
                        'product_id' => (int) $product['id'],
                        'quantity' => $qtyToAdd,
                    ];
                }
                $added++;
            }

            return ['added' => $added, 'skipped' => $skipped];
        });
    }

    private function findBuyerOrderIndex(array $orders, string $orderNumber, int $userId): ?int
    {
        foreach ($orders as $index => $order) {
            if ($order['order_number'] === $orderNumber && (int) $order['user_id'] === $userId) {
                return $index;
            }
        }

        return null;
    }
}
