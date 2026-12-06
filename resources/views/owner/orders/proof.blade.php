@php
    $themes = [
        ['bank' => 'Bank Mandala', 'header' => '#1f3a5f', 'accent' => '#2f6db3'],
        ['bank' => 'Bank Sentosa', 'header' => '#1d4d3a', 'accent' => '#2e8a63'],
    ];
    $theme = $themes[$order['proof']['style']] ?? $themes[0];
    $uploadedAt = \Carbon\CarbonImmutable::parse($order['proof']['uploaded_at']);
    $rows = [
        ['Tanggal', $uploadedAt->translatedFormat('j M Y, H:i').' WIB'],
        ['Dari', $order['buyer']],
        ['Rekening tujuan', $settings['bank_account_number'] ?? '-'],
        ['Nama penerima', $settings['bank_account_holder'] ?? '-'],
        ['Bank tujuan', $settings['bank_name'] ?? '-'],
        ['Berita', $order['number']],
        ['No. referensi', strtoupper(substr(md5($order['number']), 0, 12))],
    ];
@endphp
<svg xmlns="http://www.w3.org/2000/svg" width="360" height="640" viewBox="0 0 360 640" font-family="Arial, Helvetica, sans-serif">
    <rect width="360" height="640" fill="#f3f4f6"/>
    <rect width="360" height="120" fill="{{ $theme['header'] }}"/>
    <text x="24" y="44" fill="#ffffff" font-size="15" font-weight="700">{{ $theme['bank'] }}</text>
    <text x="24" y="66" fill="#ffffff" fill-opacity="0.7" font-size="12">m-Transfer</text>
    <rect x="16" y="88" width="328" height="512" rx="16" fill="#ffffff"/>
    <circle cx="180" cy="140" r="26" fill="{{ $theme['accent'] }}"/>
    <path d="M168 140l8 8 16-17" fill="none" stroke="#ffffff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    <text x="180" y="196" text-anchor="middle" fill="#111827" font-size="16" font-weight="700">Transfer Berhasil</text>
    <text x="180" y="236" text-anchor="middle" fill="#111827" font-size="26" font-weight="700">{{ \App\Support\Rupiah::format($order['proof']['amount']) }}</text>
    <line x1="36" y1="262" x2="324" y2="262" stroke="#e5e7eb" stroke-dasharray="4 4"/>
    @foreach ($rows as $index => [$label, $value])
        <text x="36" y="{{ 296 + $index * 40 }}" fill="#6b7280" font-size="12">{{ $label }}</text>
        <text x="324" y="{{ 296 + $index * 40 }}" text-anchor="end" fill="#111827" font-size="12" font-weight="700">{{ \Illuminate\Support\Str::limit($value, 26) }}</text>
    @endforeach
    <text x="180" y="626" text-anchor="middle" fill="#9ca3af" font-size="10">Simpan bukti ini sebagai tanda transaksi sah</text>
</svg>
