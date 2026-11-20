<?php

namespace App\Services;

use App\Data\DemoStore;
use Carbon\Carbon;
use RuntimeException;

class OrderStatusService
{
    private const ALLOWED_TRANSITIONS = [
        'menunggu_pembayaran' => ['menunggu_konfirmasi', 'dibatalkan'],
        'menunggu_konfirmasi' => ['diproses', 'menunggu_pembayaran', 'dibatalkan'],
        'diproses' => ['dikirim', 'dibatalkan'],
        'dikirim' => ['selesai'],
        'selesai' => [],
        'dibatalkan' => [],
    ];

    public const LABELS = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public function __construct(private DemoStore $store) {}

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::ALLOWED_TRANSITIONS[$from] ?? [], true);
    }

    public function transition(array &$data, int $orderIndex, string $toStatus, ?int $changedBy, ?string $note = null): void
    {
        $fromStatus = (string) $data['orders'][$orderIndex]['status'];
        if (! $this->canTransition($fromStatus, $toStatus)) {
            throw new RuntimeException('Perpindahan status pesanan tidak diizinkan.');
        }

        $now = Carbon::now('Asia/Jakarta')->toIso8601String();
        $data['orders'][$orderIndex]['status'] = $toStatus;
        $data['orders'][$orderIndex]['updated_at'] = $now;

        if ($toStatus === 'selesai') {
            $data['orders'][$orderIndex]['completed_at'] = $now;
        }

        if ($toStatus === 'dibatalkan') {
            $data['orders'][$orderIndex]['cancelled_at'] = $now;
        }

        $data['order_status_logs'][] = [
            'id' => $this->store->nextId($data['order_status_logs']),
            'order_id' => (int) $data['orders'][$orderIndex]['id'],
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'changed_by' => $changedBy,
            'note' => $note,
            'created_at' => $now,
        ];
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}
