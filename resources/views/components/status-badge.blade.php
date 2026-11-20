@props(['status'])

@php
    $labels = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'diproses' => 'Diproses',
        'dikirim' => 'Dikirim',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'menunggu' => 'Menunggu Pemeriksaan',
        'dikonfirmasi' => 'Pembayaran Dikonfirmasi',
        'ditolak' => 'Bukti Ditolak',
    ];
    $tone = match ($status) {
        'menunggu_pembayaran', 'ditolak' => 'bg-[#FBE9E1] text-[#9A3412]',
        'menunggu_konfirmasi', 'menunggu' => 'bg-[#FEF3C7] text-[#92400E]',
        'diproses', 'dikirim' => 'bg-[#DBEAFE] text-[#1E40AF]',
        'selesai', 'dikonfirmasi' => 'bg-[#DCFCE7] text-[#166534]',
        default => 'bg-surface text-ink-muted',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-medium whitespace-nowrap '.$tone]) }}>
    {{ $labels[$status] ?? ucfirst(str_replace('_', ' ', (string) $status)) }}
</span>
