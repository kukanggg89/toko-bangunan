<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'menunggu';
    case Confirmed = 'dikonfirmasi';
    case Rejected = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pemeriksaan',
            self::Confirmed => 'Pembayaran Dikonfirmasi',
            self::Rejected => 'Bukti Ditolak',
        };
    }
}
