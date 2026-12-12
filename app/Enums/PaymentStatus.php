<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Confirmed => 'Pembayaran Dikonfirmasi',
            self::Rejected => 'Bukti Ditolak',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Pending => 'review',
            self::Confirmed => 'done',
            self::Rejected => 'cancel',
        };
    }
}
