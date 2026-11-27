<?php

namespace App\Enums;

enum OrderStatus: string
{
    case AwaitingPayment = 'menunggu_pembayaran';
    case AwaitingConfirmation = 'menunggu_konfirmasi';
    case Processing = 'diproses';
    case Shipped = 'dikirim';
    case Completed = 'selesai';
    case Cancelled = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingPayment => 'Menunggu Pembayaran',
            self::AwaitingConfirmation => 'Menunggu Konfirmasi',
            self::Processing => 'Diproses',
            self::Shipped => 'Dikirim',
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

    public static function progressSteps(): array
    {
        return [self::AwaitingPayment, self::AwaitingConfirmation, self::Processing, self::Shipped, self::Completed];
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->nextStatuses(), true);
    }

    private function nextStatuses(): array
    {
        return match ($this) {
            self::AwaitingPayment => [self::AwaitingConfirmation, self::Cancelled],
            self::AwaitingConfirmation => [self::Processing, self::AwaitingPayment, self::Cancelled],
            self::Processing => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }
}
