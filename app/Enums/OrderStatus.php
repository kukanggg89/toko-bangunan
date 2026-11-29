<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'awaiting_payment';
    case AwaitingConfirmation = 'awaiting_confirmation';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case ReadyForPickup = 'ready_for_pickup';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::AwaitingConfirmation => 'Menunggu Konfirmasi',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
            self::ReadyForPickup => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu Bayar',
            self::AwaitingConfirmation => 'Konfirmasi',
            default => $this->label(),
        };
    }

    public function headline(string $fulfillmentMethod): string
    {
        $isPickup = $fulfillmentMethod === 'pickup';

        return match ($this) {
            self::AwaitingPayment => 'Selesaikan transfer agar pesanan diproses',
            self::AwaitingConfirmation => 'Bukti transfer sedang dicek toko',
            self::Processing => $isPickup ? 'Barang sedang disiapkan untuk diambil' : 'Barang sedang disiapkan untuk dikirim',
            self::Shipped => 'Pesanan sedang diantar ke alamat Anda',
            self::ReadyForPickup => 'Barang siap diambil di toko',
            self::Completed => $isPickup ? 'Pesanan sudah diambil' : 'Pesanan sudah diterima',
            self::Cancelled => 'Pesanan dibatalkan',
        };
    }

    public static function progressSteps(string $fulfillmentMethod): array
    {
        $handover = $fulfillmentMethod === 'pickup' ? self::ReadyForPickup : self::Shipped;

        return [self::AwaitingPayment, self::AwaitingConfirmation, self::Processing, $handover, self::Completed];
    }

    public function canTransitionTo(self $next, string $fulfillmentMethod): bool
    {
        return in_array($next, $this->nextStatuses($fulfillmentMethod), true);
    }

    private function nextStatuses(string $fulfillmentMethod): array
    {
        return match ($this) {
            self::AwaitingPayment => [self::AwaitingConfirmation, self::Cancelled],
            self::AwaitingConfirmation => [self::Processing, self::AwaitingPayment, self::Cancelled],
            self::Processing => [$fulfillmentMethod === 'pickup' ? self::ReadyForPickup : self::Shipped, self::Cancelled],
            self::Shipped, self::ReadyForPickup => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }
}
