<?php

namespace App\Services;

use App\Data\DemoStore;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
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
        $storedPath = $this->storeProofFile($file);
        $senderName = trim($senderName);

        return $this->store->transaction(function (array &$data) use ($orderNumber, $userId, $senderName, $storedPath): array {
            $orderIndex = $this->orderService->findBuyerOrderIndex($data['orders'], $orderNumber, $userId);
            if ($orderIndex === null) {
                return ['error' => 'Pesanan tidak ditemukan.'];
            }

            $order = $data['orders'][$orderIndex];
            if ($order['status'] !== OrderStatus::AwaitingPayment->value) {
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
                'sender_name' => $senderName,
                'status' => PaymentStatus::Pending->value,
                'owner_note' => null,
                'verified_by' => null,
                'verified_at' => null,
                'created_at' => $now->toIso8601String(),
            ];

            $this->statusService->transition(
                $data,
                $orderIndex,
                OrderStatus::AwaitingConfirmation,
                $userId,
                'Pembeli mengunggah bukti transfer atas nama '.$senderName.'.',
            );

            return ['ok' => true];
        });
    }

    private function storeProofFile(UploadedFile $file): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        return $file->storeAs('payment_proofs', Str::random(32).'.'.$extension, 'local');
    }
}
