<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    private const NO_BRAND = 'Tanpa Merek';

    public function run(): void
    {
        $ownerId = User::where('role', 'owner')->value('id');

        foreach ($this->catalog() as $categoryName => $products) {
            $category = Category::create(['name' => $categoryName, 'slug' => Str::slug($categoryName)]);

            foreach ($products as [$productName, $description, $unitName, $calculator, $variants]) {
                $product = $category->products()->create([
                    'name' => $productName,
                    'slug' => Str::slug($productName),
                    'description' => $description,
                ]);

                foreach ($variants as [$brandName, $variantName, $price, $stock, $minStock]) {
                    $variant = $product->variants()->create([
                        'brand_id' => Brand::firstOrCreate(['name' => $brandName])->id,
                        'unit_id' => Unit::firstOrCreate(['name' => $unitName])->id,
                        'variant_name' => $variantName,
                        'price' => $price,
                        'min_stock' => $minStock,
                        'calculator_basis' => $calculator[0] ?? null,
                        'capacity_per_unit' => $calculator[1] ?? null,
                        'waste_percent' => $calculator[2] ?? 0,
                    ]);

                    $variant->stockMovements()->create([
                        'created_by' => $ownerId,
                        'type' => 'stock_in',
                        'quantity' => $stock,
                        'note' => 'Stok awal',
                    ]);
                }
            }
        }
    }

    private function catalog(): array
    {
        $none = self::NO_BRAND;

        return [
            'Besi' => [
                ['Besi Beton', 'Besi beton batangan panjang 12 meter untuk tulangan kolom, balok, sloof, dan cor dak.', 'batang', ['length', 12, 10], [
                    [$none, '6 mm', 31000, 120, 30],
                    [$none, '8 mm', 46000, 90, 25],
                    [$none, '10 mm', 67000, 60, 20],
                ]],
            ],
            'Semen' => [
                ['Semen', 'Semen 50 kg untuk pasangan bata, plesteran, acian, dan pengecoran. Pilih merek sesuai kebutuhan dan anggaran.', 'sak', ['area', 8, 12], [
                    ['Gresik', '50 kg', 61000, 100, 20],
                    ['Dynamix', '50 kg', 55500, 80, 20],
                    ['Merdeka', '50 kg', 50000, 45, 15],
                ]],
            ],
            'Kayu' => [
                ['Kayu Meranti', 'Kayu meranti panjang 4 meter untuk rangka atap, kusen, dan bekisting cor.', 'batang', ['length', 4, 10], [
                    [$none, '2×4×400 cm', 17000, 150, 30],
                    [$none, '3×5×400 cm', 33000, 80, 20],
                    [$none, '4×6×400 cm', 50000, 40, 10],
                ]],
            ],
            'Galvalum' => [
                ['Hollow Galvalum', 'Hollow galvalum 2×4 cm untuk rangka plafon dan partisi. Ringan dan mudah dipotong.', 'batang', ['length', 4, 5], [
                    [$none, '2×4 cm', 18000, 120, 30],
                ]],
                ['Kanal C', 'Baja ringan profil C untuk kuda-kuda dan rangka atap.', 'batang', ['length', 6, 5], [
                    [$none, '', 97000, 60, 15],
                ]],
                ['Wall Angle', 'Profil siku untuk penahan tepi plafon gypsum di dinding.', 'batang', ['length', 3, 5], [
                    [$none, '', 11000, 200, 40],
                ]],
            ],
            'Pasir' => [
                ['Pasir Lumajang', 'Pasir hitam Lumajang untuk cor beton dan plesteran. Dijual per colt.', 'colt', ['volume', 1.25, 10], [
                    [$none, '', 460000, 8, 2],
                ]],
                ['Pasir Campur', 'Pasir campur untuk pasangan bata dan urugan. Dijual per colt.', 'colt', ['volume', 1.25, 10], [
                    [$none, '', 345000, 10, 2],
                ]],
                ['Koral', 'Batu koral untuk campuran cor beton dan lantai kerja. Dijual per colt.', 'colt', ['volume', 1.25, 10], [
                    [$none, '', 460000, 6, 2],
                ]],
            ],
            'Pintu' => [
                ['Pintu Kamar Mandi', 'Pintu kamar mandi, tersedia model polos dan model dengan kaca bulat.', 'buah', null, [
                    [$none, 'Polos', 250000, 12, 3],
                    [$none, 'Kaca Bulat', 300000, 8, 3],
                ]],
                ['Pintu Kamar', 'Pintu untuk kamar tidur dan ruangan di dalam rumah.', 'buah', null, [
                    [$none, '', 250000, 10, 3],
                ]],
            ],
            'Lem' => [
                ['Lem Rajawali', 'Lem perekat untuk pekerjaan pertukangan sehari-hari.', 'buah', null, [
                    ['Rajawali', '', 22000, 40, 10],
                ]],
                ['Lem G', 'Lem cair cepat kering untuk karet, plastik, logam, dan keramik kecil.', 'buah', null, [
                    ['G', '', 8000, 150, 30],
                ]],
                ['Lem Fox', 'Lem putih untuk kayu, triplek, dan kertas.', 'buah', null, [
                    ['Fox', '', 12000, 60, 15],
                ]],
            ],
            'Cat' => [
                ['Cat Tembok 5 kg', 'Cat tembok interior berbahan dasar air, kemasan 5 kg. Tersedia warna putih, abu-abu, dan krem.', 'kaleng', ['area', 25, 10], [
                    ['Avitex', 'Putih', 135000, 30, 8],
                    ['Avitex', 'Abu-abu', 135000, 14, 5],
                    ['Avitex', 'Krem', 135000, 4, 5],
                ]],
                ['Cat Kayu 1 kg', 'Cat kayu dan besi untuk pintu, kusen, dan pagar, kemasan 1 kg.', 'kaleng', ['area', 5, 10], [
                    ['Avian', 'Putih', 85000, 20, 5],
                    ['Avian', 'Hitam', 85000, 18, 5],
                    ['Avian', 'Coklat', 85000, 12, 5],
                ]],
                ['Pernis 1 kg', 'Pernis bening untuk melapis dan mengilapkan permukaan kayu, kemasan 1 kg.', 'kaleng', ['area', 6, 10], [
                    ['Boyo', '', 105000, 15, 5],
                ]],
            ],
            'Tiner' => [
                ['Tiner A Special', 'Pengencer cat duco dan NC, hasilnya halus dan cepat kering.', 'botol', null, [
                    ['Avian', '1 liter', 40000, 25, 6],
                ]],
                ['Tiner B', 'Pengencer cat sintetis untuk kayu dan besi, juga untuk mencuci kuas.', 'botol', null, [
                    ['Avian', '1 liter', 30000, 30, 8],
                    ['Avian', '350 ml', 18500, 45, 10],
                ]],
            ],
            'Kuas' => [
                ['Kuas Cat', 'Kuas cat untuk tembok, kayu, dan besi. Tersedia ukuran 2, 3, dan 4 inci.', 'buah', null, [
                    ['Eterna', '2 inci', 9500, 50, 10],
                    ['Eterna', '3 inci', 13000, 40, 10],
                    ['Eterna', '4 inci', 21000, 6, 10],
                ]],
            ],
        ];
    }
}
