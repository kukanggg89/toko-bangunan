<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PaymentService
{
    private const PROOF_DISK = 'local';

    public function __construct(
        private OrderService $orderService,
        private OrderStatusService $statusService,
    ) {}

    public function uploadProof(Order $order, string $senderName, UploadedFile $file): array
    {
        $proofHash = hash_file('sha256', $file->getRealPath());

        return Cache::lock('payment-proof:'.$proofHash, 10)->block(5, function () use ($order, $senderName, $file, $proofHash): array {
            $this->backfillMissingHashes();

            if ($this->hashAlreadyActive($proofHash)) {
                return ['error' => 'Bukti transfer ini sudah dipakai untuk pesanan lain. Kirim bukti transfer yang berbeda untuk pesanan ini.'];
            }

            $proofPath = $this->storeProof($file);

            try {
                $result = $this->statusService->withLockedOrder(
                    $order->id,
                    fn (Order $order): array => $this->recordProof($order, trim($senderName), $proofPath, $proofHash),
                );
            } catch (Throwable $exception) {
                Storage::disk(self::PROOF_DISK)->delete($proofPath);

                throw $exception;
            }

            if (isset($result['error'])) {
                Storage::disk(self::PROOF_DISK)->delete($proofPath);
            }

            return $result;
        });
    }

    public function proofFilePath(string $proofPath): ?string
    {
        $disk = Storage::disk(self::PROOF_DISK);

        return $disk->exists($proofPath) ? $disk->path($proofPath) : null;
    }

    public function hashFor(Payment $payment): ?string
    {
        if (is_string($payment->proof_hash) && $payment->proof_hash !== '') {
            return $payment->proof_hash;
        }

        $path = $this->proofFilePath($payment->proof_path);
        if ($path === null) {
            return null;
        }

        $hash = hash_file('sha256', $path);
        $payment->forceFill(['proof_hash' => $hash])->save();

        return $hash;
    }

    private function hashAlreadyActive(string $proofHash): bool
    {
        return Payment::query()
            ->where('proof_hash', $proofHash)
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Confirmed])
            ->exists();
    }

    private function backfillMissingHashes(): void
    {
        Payment::query()
            ->whereNull('proof_hash')
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Confirmed])
            ->chunkById(100, function ($payments): void {
                foreach ($payments as $payment) {
                    $this->hashFor($payment);
                }
            });
    }

    private function recordProof(Order $order, string $senderName, string $proofPath, string $proofHash): array
    {
        if ($this->orderService->expireIfOverdue($order)) {
            return ['error' => 'Batas waktu pembayaran sudah lewat, pesanan dibatalkan otomatis.'];
        }

        if ($order->status !== OrderStatus::AwaitingPayment) {
            return ['error' => 'Bukti transfer tidak bisa dikirim untuk pesanan ini lagi.'];
        }

        $order->payments()->create([
            'proof_path' => $proofPath,
            'proof_hash' => $proofHash,
            'sender_name' => $senderName,
            'status' => PaymentStatus::Pending,
        ]);
        $this->statusService->transition($order, OrderStatus::AwaitingConfirmation, $order->user_id);

        return ['ok' => true];
    }

    private function storeProof(UploadedFile $file): string
    {
        return $file->storeAs('payment_proofs', Str::random(40).'.'.$file->guessExtension(), self::PROOF_DISK);
    }
}
