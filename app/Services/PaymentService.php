<?php

namespace App\Services;

use App\Data\DemoStore;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private DemoStore $store,
        private OrderService $orderService,
        private OrderStatusService $statusService,
    ) {}

    public function uploadProof(string $orderNumber, int $userId, string $senderName, UploadedFile $file): array
    {
        $this->orderService->expireOverdueOrders();

        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $filename = Str::random(32).'.'.$extension;
        $storedPath = $file->storeAs('payment_proofs', $filename, 'local');

        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId, $senderName, $storedPath): array {
            $orderIndex = null;
            foreach ($data['orders'] as $index => $order) {
                if ($order['order_number'] === $orderNumber && (int) $order['user_id'] === $userId) {
                    $orderIndex = $index;
                    break;
                }
            }

            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $order = $data['orders'][$orderIndex];
            if ($order['status'] !== 'menunggu_pembayaran') {
                return ['error' => 'Bukti transfer tidak dapat diunggah untuk status pesanan saat ini.'];
            }

            $now = Carbon::now('Asia/Jakarta');
            if ($now->greaterThan(Carbon::parse($order['payment_due_at']))) {
                return ['error' => 'Batas waktu pembayaran sudah lewat. Pesanan dibatalkan otomatis.'];
            }

            $data['payments'][] = [
                'id' => $this->store->nextId($data['payments']),
                'order_id' => (int) $order['id'],
                'amount' => (int) $order['total'],
                'method' => 'transfer_manual',
                'proof_path' => $storedPath,
                'sender_name' => trim($senderName),
                'status' => 'menunggu',
                'owner_note' => null,
                'verified_by' => null,
                'verified_at' => null,
                'created_at' => $now->toIso8601String(),
            ];

            $this->statusService->transition(
                $data,
                $orderIndex,
                'menunggu_konfirmasi',
                $userId,
                'Pembeli mengunggah bukti transfer atas nama '.trim($senderName).'.',
            );

            return ['ok' => true];
        });
    }
}
