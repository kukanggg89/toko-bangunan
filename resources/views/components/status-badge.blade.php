@props(['status'])

@php
    $map = [
        'menunggu_pembayaran' => ['label' => 'Menunggu Pembayaran', 'classes' => 'bg-[#FFEDD5] text-[#9A3412]'],
        'menunggu_konfirmasi' => ['label' => 'Menunggu Konfirmasi', 'classes' => 'bg-[#FFEDD5] text-[#9A3412]'],
        'diproses' => ['label' => 'Diproses', 'classes' => 'bg-[#DBEAFE] text-[#1E40AF]'],
        'dikirim' => ['label' => 'Dikirim', 'classes' => 'bg-[#DBEAFE] text-[#1E40AF]'],
        'selesai' => ['label' => 'Selesai', 'classes' => 'bg-[#DCFCE7] text-[#166534]'],
        'dibatalkan' => ['label' => 'Dibatalkan', 'classes' => 'bg-[#FEE2E2] text-[#991B1B]'],
        'menunggu' => ['label' => 'Menunggu Pemeriksaan', 'classes' => 'bg-[#FFEDD5] text-[#9A3412]'],
        'dikonfirmasi' => ['label' => 'Pembayaran Dikonfirmasi', 'classes' => 'bg-[#DCFCE7] text-[#166534]'],
        'ditolak' => ['label' => 'Bukti Ditolak', 'classes' => 'bg-[#FEE2E2] text-[#991B1B]'],
    ];
    $item = $map[$status] ?? ['label' => ucfirst(str_replace('_', ' ', (string) $status)), 'classes' => 'bg-surface-alt text-ink'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 text-xs font-medium tracking-tight '.$item['classes']]) }}>
    {{ $item['label'] }}
</span>
