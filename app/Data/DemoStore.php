<?php

namespace App\Data;

use Carbon\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class DemoStore
{
    private string $dataPath;
    private string $lockPath;

    public function __construct()
    {
        $this->dataPath = storage_path('app/demo_data.json');
        $this->lockPath = storage_path('app/demo_data.lock');
    }

    public function read(): array
    {
        if (! file_exists($this->dataPath)) {
            return $this->transaction(fn (array $data) => $data);
        }

        $raw = file_get_contents($this->dataPath);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($decoded)) {
            return $this->reset();
        }

        return $decoded;
    }

    public function transaction(callable $callback): mixed
    {
        $directory = dirname($this->dataPath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($this->lockPath, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka kunci penyimpanan lokal.');
        }

        try {
            flock($handle, LOCK_EX);

            if (! file_exists($this->dataPath)) {
                $data = $this->seedData();
                $this->writeRaw($data);
            } else {
                $raw = file_get_contents($this->dataPath);
                $decoded = is_string($raw) ? json_decode($raw, true) : null;
                $data = is_array($decoded) ? $decoded : $this->seedData();
            }

            $result = $callback($data);
            $this->writeRaw($data);

            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function reset(): array
    {
        return $this->transaction(function (array &$data): array {
            $data = $this->seedData();

            return $data;
        });
    }

    public function nextId(array $rows): int
    {
        if ($rows === []) {
            return 1;
        }

        return max(array_map(fn (array $row): int => (int) ($row['id'] ?? 0), $rows)) + 1;
    }

    private function writeRaw(array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException('Gagal menyusun data penyimpanan.');
        }

        $tmpPath = $this->dataPath.'.tmp';
        file_put_contents($tmpPath, $json, LOCK_EX);
        rename($tmpPath, $this->dataPath);
    }

    private function seedProducts(string $createdAt): array
    {
        $semen = [
            'id' => 1, 'category_id' => 1, 'type' => 'Semen Portland', 'brand' => 'Semen Gresik',
            'variant' => ['Berat' => '50 kg'], 'slug' => 'semen-portland-50kg',
            'description' => 'Semen Portland Komposit (PCC) serbaguna untuk pasangan bata, plesteran, acian, dan pengecoran struktur rumah tinggal. Daya rekat stabil dan mudah diaduk.',
            'specifications' => [
                'Berat bersih' => '50 kg per sak',
                'Standar mutu' => 'SNI 7064',
                'Penggunaan' => 'Pasangan bata, plesteran, acian, cor lantai',
                'Penyimpanan' => 'Simpan di tempat kering beralas palet',
            ],
            'unit' => 'sak', 'price' => 65000, 'stock' => 140, 'min_stock' => 25, 'image' => '/images/prod-semen.jpg',
        ];

        $bata = [
            'id' => 2, 'category_id' => 2, 'type' => 'Bata Ringan', 'brand' => 'Grand Elephant',
            'variant' => ['Tebal' => '10 cm'], 'slug' => 'bata-ringan-hebel-10cm',
            'description' => 'Bata ringan AAC presisi tinggi dengan pori halus untuk dinding interior dan eksterior. Pemasangan cepat, hemat perekat, dan membantu meredam panas ruangan.',
            'specifications' => [
                'Dimensi' => '10 x 20 x 60 cm',
                'Kebutuhan per m2' => '± 8,3 buah dinding',
                'Isi per m3' => '83 buah',
                'Perekat disarankan' => 'Mortar tipis 3 mm',
            ],
            'unit' => 'buah', 'price' => 9000, 'stock' => 640, 'min_stock' => 100, 'image' => '/images/prod-hebel.jpg',
        ];

        $besi = [
            'id' => 3, 'category_id' => 3, 'type' => 'Besi Beton Ulir', 'brand' => 'Krakatau Steel',
            'variant' => ['Diameter' => 'D10'], 'slug' => 'besi-beton-ulir-10mm',
            'description' => 'Baja tulangan beton sirip panjang utuh 12 meter. Permukaan ulir meningkatkan ikatan mekanis pada adukan beton untuk kolom, balok, dan sloof.',
            'specifications' => [
                'Diameter nominal' => '10 mm',
                'Panjang batang' => '12 meter',
                'Standar mutu' => 'SNI 2052',
                'Permukaan' => 'Ulir (deformed)',
            ],
            'unit' => 'batang', 'price' => 78000, 'stock' => 65, 'min_stock' => 15, 'image' => '/images/prod-besi.jpg',
        ];

        $cat = [
            'id' => 4, 'category_id' => 4, 'type' => 'Cat Tembok Interior', 'brand' => 'Dulux',
            'variant' => ['Warna' => 'Putih', 'Berat' => '5 kg'], 'slug' => 'cat-tembok-interior-5kg',
            'description' => 'Cat tembok berbahan dasar air dengan hasil akhir matte lembut dan rendah bau. Daya tutup rata untuk dinding ruang tamu, kamar tidur, dan dapur kering.',
            'specifications' => [
                'Berat bersih' => '5 kg per kaleng',
                'Hasil akhir' => 'Matte halus',
                'Daya sebar teoritis' => '10 - 12 m2 per kg (1 lapis)',
                'Waktu kering sentuh' => '30 menit',
            ],
            'unit' => 'kaleng', 'price' => 145000, 'stock' => 12, 'min_stock' => 15, 'image' => '/images/prod-cat.jpg',
        ];

        $granit = [
            'id' => 5, 'category_id' => 5, 'type' => 'Granit Lantai', 'brand' => 'Roman',
            'variant' => ['Warna' => 'Abu', 'Ukuran' => '60 × 60 cm'], 'slug' => 'granit-lantai-60x60-matte',
            'description' => 'Ubin granit homogeneous tile dengan permukaan matte anti-silau. Cocok untuk lantai dapur, ruang keluarga, dan teras beratap.',
            'specifications' => [
                'Ukuran keping' => '60 x 60 cm',
                'Isi per dus' => '4 keping (1,44 m2)',
                'Permukaan' => 'Matte natural stone',
                'Tepian' => 'Cutting presisi (rectified)',
            ],
            'unit' => 'dus', 'price' => 168000, 'stock' => 42, 'min_stock' => 10, 'image' => '/images/prod-keramik.jpg',
        ];

        $pipa = [
            'id' => 6, 'category_id' => 6, 'type' => 'Pipa PVC AW', 'brand' => 'Rucika',
            'variant' => ['Diameter' => '3 inch'], 'slug' => 'pipa-pvc-aw-3-inch',
            'description' => 'Pipa PVC kelas AW berdinding tebal untuk saluran air bertekanan dan pembuangan utama kamar mandi atau dapur. Tahan korosi dan mudah disambung.',
            'specifications' => [
                'Diameter' => '3 inch',
                'Panjang batang' => '4 meter',
                'Kelas pipa' => 'AW (dinding tebal)',
                'Warna' => 'Abu-abu standar',
            ],
            'unit' => 'batang', 'price' => 92000, 'stock' => 34, 'min_stock' => 10, 'image' => '/images/prod-pipa.jpg',
        ];

        $rows = [
            $semen,
            $bata,
            $besi,
            $cat,
            $granit,
            $pipa,
            [
                'id' => 7, 'category_id' => 1, 'type' => 'Pasir Bangunan Ayak', 'brand' => null, 'variant' => [],
                'slug' => 'pasir-bangunan-karung',
                'description' => 'Pasir cor dan pasang yang sudah diayak bersih dari kerikil kasar dan lumpur. Dikemas per karung agar praktis untuk renovasi rumah skala kecil hingga menengah.',
                'specifications' => [
                    'Kemasan' => 'Karung anyaman (± 30 kg)',
                    'Tekstur' => 'Halus - sedang, sudah diayak',
                    'Penggunaan' => 'Plesteran dinding, pasang keramik, adukan beton',
                ],
                'unit' => 'karung', 'price' => 28000, 'stock' => 95, 'min_stock' => 20, 'image' => '/images/prod-pasir.jpg',
            ],
            [
                'id' => 8, 'category_id' => 6, 'type' => 'Set Sekop & Sendok Semen', 'brand' => 'Tekiro', 'variant' => [],
                'slug' => 'set-sekop-sendok-semen',
                'description' => 'Paket perkakas tukang terdiri dari satu sekop kotak baja tempa bergagang kayu keras dan satu sendok semen stainless untuk mengaduk serta meratakan adukan.',
                'specifications' => [
                    'Isi paket' => '1 sekop baja + 1 sendok semen',
                    'Material bilah' => 'Baja tempa lapis matte',
                    'Gagang' => 'Kayu keras dengan pegangan D',
                ],
                'unit' => 'set', 'price' => 115000, 'stock' => 7, 'min_stock' => 10, 'image' => '/images/prod-sekop.jpg',
            ],
            array_replace_recursive($semen, ['id' => 9, 'variant' => ['Berat' => '40 kg'], 'slug' => 'semen-portland-semen-gresik-40kg', 'specifications' => ['Berat bersih' => '40 kg per sak'], 'price' => 54000, 'stock' => 80]),
            array_replace_recursive($semen, ['id' => 10, 'brand' => 'Dynamix', 'slug' => 'semen-portland-dynamix-50kg', 'price' => 62000, 'stock' => 110]),
            array_replace_recursive($bata, ['id' => 11, 'variant' => ['Tebal' => '7,5 cm'], 'slug' => 'bata-ringan-grand-elephant-7-5cm', 'specifications' => ['Dimensi' => '7,5 x 20 x 60 cm', 'Isi per m3' => '111 buah'], 'price' => 7500, 'stock' => 420]),
            array_replace_recursive($bata, ['id' => 12, 'brand' => 'Citicon', 'slug' => 'bata-ringan-citicon-10cm', 'price' => 8500, 'stock' => 380]),
            array_replace_recursive($besi, ['id' => 13, 'variant' => ['Diameter' => 'D13'], 'slug' => 'besi-beton-ulir-krakatau-steel-d13', 'specifications' => ['Diameter nominal' => '13 mm'], 'price' => 132000, 'stock' => 40]),
            array_replace_recursive($besi, ['id' => 14, 'brand' => 'Master Steel', 'slug' => 'besi-beton-ulir-master-steel-d10', 'price' => 74000, 'stock' => 50]),
            array_replace_recursive($cat, ['id' => 15, 'variant' => ['Berat' => '25 kg'], 'slug' => 'cat-tembok-dulux-putih-25kg', 'specifications' => ['Berat bersih' => '25 kg per pail'], 'price' => 640000, 'stock' => 9, 'min_stock' => 5]),
            array_replace_recursive($cat, ['id' => 16, 'brand' => 'Avian', 'variant' => ['Warna' => 'Abu Muda'], 'slug' => 'cat-tembok-avian-abu-muda-5kg', 'price' => 152000, 'stock' => 18]),
            array_replace_recursive($cat, ['id' => 17, 'brand' => 'Nippon Paint', 'slug' => 'cat-tembok-nippon-paint-putih-5kg', 'price' => 128000, 'stock' => 26]),
            array_replace_recursive($granit, ['id' => 18, 'variant' => ['Warna' => 'Putih'], 'slug' => 'granit-lantai-roman-putih-60x60', 'price' => 172000, 'stock' => 30]),
            array_replace_recursive($granit, ['id' => 19, 'variant' => ['Ukuran' => '80 × 80 cm'], 'slug' => 'granit-lantai-roman-abu-80x80', 'specifications' => ['Ukuran keping' => '80 x 80 cm', 'Isi per dus' => '3 keping (1,92 m2)'], 'price' => 285000, 'stock' => 16]),
            array_replace_recursive($granit, ['id' => 20, 'brand' => 'Niro Granite', 'slug' => 'granit-lantai-niro-granite-abu-60x60', 'price' => 155000, 'stock' => 28]),
            array_replace_recursive($pipa, ['id' => 21, 'variant' => ['Diameter' => '2 inch'], 'slug' => 'pipa-pvc-aw-rucika-2-inch', 'specifications' => ['Diameter' => '2 inch'], 'price' => 61000, 'stock' => 45]),
            array_replace_recursive($pipa, ['id' => 22, 'brand' => 'Maspion', 'slug' => 'pipa-pvc-aw-maspion-3-inch', 'price' => 88000, 'stock' => 22]),
        ];

        return array_map(fn (array $row): array => $row + [
            'name' => implode(' ', array_filter([$row['type'], $row['brand'], ...array_values($row['variant'])])),
            'type_slug' => Str::slug($row['type']),
            'is_active' => true,
            'created_at' => $createdAt,
        ], $rows);
    }

    private function seedData(): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $yesterday = $now->copy()->subDay();
        $twoDaysAgo = $now->copy()->subDays(2);

        return [
            'settings' => [
                'store_name' => 'TB Sumber Jaya',
                'store_tagline' => 'Bahan bangunan lengkap untuk renovasi dan proyek satu kota.',
                'store_phone' => '0812-3456-7890',
                'store_email' => 'toko@sumberjaya.example',
                'store_address' => 'Jl. Raya Pembangunan, Kec. Sukmajaya',
                'opening_hours' => 'Senin - Sabtu, 07.30 - 17.00 WIB',
                'bank_name' => 'Bank BCA',
                'bank_account_number' => '5480 1293 84',
                'bank_account_holder' => 'TB Sumber Jaya',
                'payment_deadline_hours' => 24,
            ],
            'users' => [
                [
                    'id' => 1,
                    'username' => 'admin',
                    'name' => 'Pak Hendra',
                    'email' => 'admin@sumberjaya.example',
                    'phone' => '0812-3456-7890',
                    'password' => 'admin',
                    'role' => 'owner',
                    'is_active' => true,
                    'created_at' => $twoDaysAgo->toIso8601String(),
                ],
                [
                    'id' => 2,
                    'username' => 'user',
                    'name' => 'Rina Kusuma',
                    'email' => 'user@sumberjaya.example',
                    'phone' => '0813-8821-4402',
                    'password' => 'user',
                    'role' => 'buyer',
                    'is_active' => true,
                    'created_at' => $twoDaysAgo->toIso8601String(),
                ],
            ],
            'shipping_zones' => [
                [
                    'id' => 1,
                    'name' => 'Kecamatan Pusat Kota',
                    'fee' => 25000,
                    'estimated_days' => 1,
                    'is_active' => true,
                ],
                [
                    'id' => 2,
                    'name' => 'Kecamatan Timur & Utara',
                    'fee' => 40000,
                    'estimated_days' => 1,
                    'is_active' => true,
                ],
                [
                    'id' => 3,
                    'name' => 'Kecamatan Selatan & Barat',
                    'fee' => 50000,
                    'estimated_days' => 2,
                    'is_active' => true,
                ],
                [
                    'id' => 4,
                    'name' => 'Area Pinggiran Kota',
                    'fee' => 75000,
                    'estimated_days' => 2,
                    'is_active' => true,
                ],
            ],
            'addresses' => [
                [
                    'id' => 1,
                    'user_id' => 2,
                    'shipping_zone_id' => 1,
                    'label' => 'Rumah',
                    'recipient_name' => 'Rina Kusuma',
                    'phone' => '0813-8821-4402',
                    'street' => 'Jl. Cendana Blok B, Kec. Pusat Kota',
                    'notes' => 'Gerbang abu-abu, depan taman kecil',
                    'is_default' => true,
                ],
            ],
            'categories' => [
                ['id' => 1, 'name' => 'Semen & Perekat', 'slug' => 'semen-perekat'],
                ['id' => 2, 'name' => 'Bata & Dinding', 'slug' => 'bata-dinding'],
                ['id' => 3, 'name' => 'Besi & Baja', 'slug' => 'besi-baja'],
                ['id' => 4, 'name' => 'Cat & Pelapis', 'slug' => 'cat-pelapis'],
                ['id' => 5, 'name' => 'Keramik & Granit', 'slug' => 'keramik-granit'],
                ['id' => 6, 'name' => 'Pipa & Perkakas', 'slug' => 'pipa-perkakas'],
            ],
            'products' => $this->seedProducts($twoDaysAgo->toIso8601String()),
            'cart_items' => [],
            'orders' => [
                [
                    'id' => 1,
                    'order_number' => 'TB-'.$yesterday->format('Ymd').'-0001',
                    'user_id' => 2,
                    'status' => 'dikirim',
                    'recipient_name' => 'Rina Kusuma',
                    'recipient_phone' => '0813-8821-4402',
                    'shipping_address' => 'Jl. Cendana Blok B, Kec. Pusat Kota (Gerbang abu-abu, depan taman kecil)',
                    'shipping_zone_name' => 'Kecamatan Pusat Kota',
                    'subtotal' => 768000,
                    'shipping_fee' => 25000,
                    'total' => 793000,
                    'note' => 'Tolong turunkan di carport depan.',
                    'payment_due_at' => $yesterday->copy()->addHours(24)->toIso8601String(),
                    'cancelled_by' => null,
                    'cancel_reason' => null,
                    'cancelled_at' => null,
                    'completed_at' => null,
                    'created_at' => $yesterday->copy()->setTime(9, 15)->toIso8601String(),
                    'updated_at' => $now->copy()->subHours(2)->toIso8601String(),
                ],
                [
                    'id' => 2,
                    'order_number' => 'TB-'.$twoDaysAgo->format('Ymd').'-0002',
                    'user_id' => 2,
                    'status' => 'selesai',
                    'recipient_name' => 'Rina Kusuma',
                    'recipient_phone' => '0813-8821-4402',
                    'shipping_address' => 'Jl. Cendana Blok B, Kec. Pusat Kota (Gerbang abu-abu, depan taman kecil)',
                    'shipping_zone_name' => 'Kecamatan Pusat Kota',
                    'subtotal' => 390000,
                    'shipping_fee' => 25000,
                    'total' => 415000,
                    'note' => null,
                    'payment_due_at' => $twoDaysAgo->copy()->addHours(24)->toIso8601String(),
                    'cancelled_by' => null,
                    'cancel_reason' => null,
                    'cancelled_at' => null,
                    'completed_at' => $yesterday->copy()->setTime(15, 40)->toIso8601String(),
                    'created_at' => $twoDaysAgo->copy()->setTime(10, 30)->toIso8601String(),
                    'updated_at' => $yesterday->copy()->setTime(15, 40)->toIso8601String(),
                ],
            ],
            'order_items' => [
                [
                    'id' => 1,
                    'order_id' => 1,
                    'product_id' => 5,
                    'product_name' => 'Granit Lantai Roman Abu 60 × 60 cm',
                    'product_type' => 'Granit Lantai',
                    'variant_label' => 'Roman / Abu / 60 × 60 cm',
                    'unit' => 'dus',
                    'price' => 168000,
                    'quantity' => 4,
                    'subtotal' => 672000,
                ],
                [
                    'id' => 2,
                    'order_id' => 1,
                    'product_id' => 6,
                    'product_name' => 'Pipa PVC AW Rucika 3 inch',
                    'product_type' => 'Pipa PVC AW',
                    'variant_label' => 'Rucika / 3 inch',
                    'unit' => 'batang',
                    'price' => 92000,
                    'quantity' => 1,
                    'subtotal' => 92000,
                ],
                [
                    'id' => 3,
                    'order_id' => 2,
                    'product_id' => 1,
                    'product_name' => 'Semen Portland Semen Gresik 50 kg',
                    'product_type' => 'Semen Portland',
                    'variant_label' => 'Semen Gresik / 50 kg',
                    'unit' => 'sak',
                    'price' => 65000,
                    'quantity' => 6,
                    'subtotal' => 390000,
                ],
            ],
            'payments' => [
                [
                    'id' => 1,
                    'order_id' => 1,
                    'amount' => 793000,
                    'method' => 'transfer_manual',
                    'proof_path' => null,
                    'sender_name' => 'Rina Kusuma',
                    'status' => 'dikonfirmasi',
                    'owner_note' => 'Mutasi BCA sesuai nominal pesanan.',
                    'verified_by' => 1,
                    'verified_at' => $yesterday->copy()->setTime(11, 20)->toIso8601String(),
                    'created_at' => $yesterday->copy()->setTime(10, 45)->toIso8601String(),
                ],
                [
                    'id' => 2,
                    'order_id' => 2,
                    'amount' => 415000,
                    'method' => 'transfer_manual',
                    'proof_path' => null,
                    'sender_name' => 'Rina Kusuma',
                    'status' => 'dikonfirmasi',
                    'owner_note' => 'Pembayaran diterima.',
                    'verified_by' => 1,
                    'verified_at' => $twoDaysAgo->copy()->setTime(13, 10)->toIso8601String(),
                    'created_at' => $twoDaysAgo->copy()->setTime(12, 20)->toIso8601String(),
                ],
            ],
            'shipments' => [
                [
                    'id' => 1,
                    'order_id' => 1,
                    'status' => 'dikirim',
                    'driver_name' => 'Budi Santoso',
                    'vehicle_note' => 'Pickup Bak Terbuka (Armada Toko)',
                    'estimated_arrival' => $now->format('Y-m-d'),
                    'shipped_at' => $now->copy()->subHours(2)->toIso8601String(),
                    'delivered_at' => null,
                    'notes' => 'Berangkat dari toko pukul 09.30 WIB.',
                ],
                [
                    'id' => 2,
                    'order_id' => 2,
                    'status' => 'diterima',
                    'driver_name' => 'Budi Santoso',
                    'vehicle_note' => 'Pickup Bak Terbuka (Armada Toko)',
                    'estimated_arrival' => $yesterday->format('Y-m-d'),
                    'shipped_at' => $yesterday->copy()->setTime(10, 0)->toIso8601String(),
                    'delivered_at' => $yesterday->copy()->setTime(15, 40)->toIso8601String(),
                    'notes' => 'Barang diterima langsung oleh penerima.',
                ],
            ],
            'order_status_logs' => [
                [
                    'id' => 1,
                    'order_id' => 1,
                    'from_status' => null,
                    'to_status' => 'menunggu_pembayaran',
                    'changed_by' => 2,
                    'note' => 'Pesanan dibuat oleh pembeli.',
                    'created_at' => $yesterday->copy()->setTime(9, 15)->toIso8601String(),
                ],
                [
                    'id' => 2,
                    'order_id' => 1,
                    'from_status' => 'menunggu_pembayaran',
                    'to_status' => 'menunggu_konfirmasi',
                    'changed_by' => 2,
                    'note' => 'Bukti transfer diunggah oleh pembeli.',
                    'created_at' => $yesterday->copy()->setTime(10, 45)->toIso8601String(),
                ],
                [
                    'id' => 3,
                    'order_id' => 1,
                    'from_status' => 'menunggu_konfirmasi',
                    'to_status' => 'diproses',
                    'changed_by' => 1,
                    'note' => 'Pembayaran dikonfirmasi, barang disiapkan di gudang.',
                    'created_at' => $yesterday->copy()->setTime(11, 20)->toIso8601String(),
                ],
                [
                    'id' => 4,
                    'order_id' => 1,
                    'from_status' => 'diproses',
                    'to_status' => 'dikirim',
                    'changed_by' => 1,
                    'note' => 'Barang diantar menggunakan armada toko.',
                    'created_at' => $now->copy()->subHours(2)->toIso8601String(),
                ],
                [
                    'id' => 5,
                    'order_id' => 2,
                    'from_status' => null,
                    'to_status' => 'menunggu_pembayaran',
                    'changed_by' => 2,
                    'note' => 'Pesanan dibuat oleh pembeli.',
                    'created_at' => $twoDaysAgo->copy()->setTime(10, 30)->toIso8601String(),
                ],
                [
                    'id' => 6,
                    'order_id' => 2,
                    'from_status' => 'menunggu_pembayaran',
                    'to_status' => 'diproses',
                    'changed_by' => 1,
                    'note' => 'Pembayaran dikonfirmasi.',
                    'created_at' => $twoDaysAgo->copy()->setTime(13, 10)->toIso8601String(),
                ],
                [
                    'id' => 7,
                    'order_id' => 2,
                    'from_status' => 'diproses',
                    'to_status' => 'dikirim',
                    'changed_by' => 1,
                    'note' => 'Pesanan berangkat menuju alamat tujuan.',
                    'created_at' => $yesterday->copy()->setTime(10, 0)->toIso8601String(),
                ],
                [
                    'id' => 8,
                    'order_id' => 2,
                    'from_status' => 'dikirim',
                    'to_status' => 'selesai',
                    'changed_by' => 2,
                    'note' => 'Pembeli mengonfirmasi pesanan diterima.',
                    'created_at' => $yesterday->copy()->setTime(15, 40)->toIso8601String(),
                ],
            ],
            'stock_movements' => [
                [
                    'id' => 1,
                    'product_id' => 5,
                    'order_id' => 1,
                    'user_id' => 2,
                    'type' => 'pesanan',
                    'quantity' => -4,
                    'stock_before' => 46,
                    'stock_after' => 42,
                    'note' => 'Pesanan TB-'.$yesterday->format('Ymd').'-0001',
                    'created_at' => $yesterday->copy()->setTime(9, 15)->toIso8601String(),
                ],
                [
                    'id' => 2,
                    'product_id' => 6,
                    'order_id' => 1,
                    'user_id' => 2,
                    'type' => 'pesanan',
                    'quantity' => -1,
                    'stock_before' => 35,
                    'stock_after' => 34,
                    'note' => 'Pesanan TB-'.$yesterday->format('Ymd').'-0001',
                    'created_at' => $yesterday->copy()->setTime(9, 15)->toIso8601String(),
                ],
                [
                    'id' => 3,
                    'product_id' => 1,
                    'order_id' => 2,
                    'user_id' => 2,
                    'type' => 'pesanan',
                    'quantity' => -6,
                    'stock_before' => 146,
                    'stock_after' => 140,
                    'note' => 'Pesanan TB-'.$twoDaysAgo->format('Ymd').'-0002',
                    'created_at' => $twoDaysAgo->copy()->setTime(10, 30)->toIso8601String(),
                ],
            ],
            'idempotency_keys' => [],
        ];
    }
}
