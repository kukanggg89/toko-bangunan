<?php

namespace App\Services;

use App\Data\DemoStore;
use App\Enums\OrderStatus;
use Carbon\Carbon;
use RuntimeException;

class OrderStatusService
{
    public function __construct(private DemoStore $store) {}

    public function transition(array &$data, int $orderIndex, OrderStatus $toStatus, ?int $changedBy, ?string $note = null): void
    {
        $fromStatus = OrderStatus::from($data['orders'][$orderIndex]['status']);
        if (! $fromStatus->canTransitionTo($toStatus)) {
            throw new RuntimeException('Perpindahan status pesanan tidak diizinkan.');
        }

        $now = Carbon::now('Asia/Jakarta')->toIso8601String();
        $data['orders'][$orderIndex]['status'] = $toStatus->value;
        $data['orders'][$orderIndex]['updated_at'] = $now;

        if ($toStatus === OrderStatus::Completed) {
            $data['orders'][$orderIndex]['completed_at'] = $now;
        }

        if ($toStatus === OrderStatus::Cancelled) {
            $data['orders'][$orderIndex]['cancelled_at'] = $now;
        }

        $data['order_status_logs'][] = [
            'id' => $this->store->nextId($data['order_status_logs']),
            'order_id' => (int) $data['orders'][$orderIndex]['id'],
            'from_status' => $fromStatus->value,
            'to_status' => $toStatus->value,
            'changed_by' => $changedBy,
            'note' => $note,
            'created_at' => $now,
        ];
    }
}
