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
            $category = Category::create([
                'name' => $categoryName,
                'slug' => Str::slug($categoryName),
            ]);

            foreach ($products as [
                $productName,
                $description,
                $unitName,
                $calculator,
                $variants,
            ]) {
                $product = $category->products()->create([
                    'name' => $productName,
                    'slug' => Str::slug($productName),
                    'description' => $description,
                ]);

                foreach ($variants as [
                    $brandName,
                    $variantName,
                    $price,
                    $stock,
                    $minStock,
                ]) {
                    $variant = $product->variants()->create([
                        'brand_id' => Brand::firstOrCreate([
                            'name' => $brandName,
                        ])->id,
                        'unit_id' => Unit::firstOrCreate([
                            'name' => $unitName,
                        ])->id,
                        'variant_name' => $variantName,
                        'price' => $price,
                        'min_stock' => $minStock,
                        'calculator_basis' => $calculator[0] ?? null,
                        'capacity_per_unit' => $calculator[1] ?? null,
                        'waste_percent' => $calculator[2] ?? 0,
                    ]);

                    if ($stock > 0) {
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
    }

    public function catalog(): array
    {
        $none = self::NO_BRAND;

        return [
            'Besi' => [
                [
                    'Besi Beton',
                    'Besi beton batangan panjang 12 meter untuk tulangan kolom, balok, sloof, dan cor dak.',
                    'batang',
                    ['length', 12, 10],
                    [
                        [$none, '6 mm', 31000, 120, 30],
                        [$none, '8 mm', 46000, 90, 25],
                        [$none, '10 mm', 67000, 60, 20],
                    ],
                ],
            ],

            'Semen' => [
                [
                    'Semen',
                    'Semen 50 kg untuk pasangan bata, plesteran, acian, dan pengecoran. Pilih merek sesuai kebutuhan dan anggaran.',
                    'sak',
                    ['area', 8, 12],
                    [
                        ['Gresik', '50 kg', 61000, 100, 20],
                        ['Dynamix', '50 kg', 55500, 80, 20],
                        ['Merdeka', '50 kg', 50000, 45, 15],
                    ],
                ],
            ],

            'Kayu' => [
                [
                    'Kayu Meranti',
                    'Kayu meranti panjang 4 meter untuk rangka atap, kusen, dan bekisting cor.',
                    'batang',
                    ['length', 4, 10],
                    [
                        [$none, '2×4×400 cm', 17000, 150, 30],
                        [$none, '3×5×400 cm', 33000, 80, 20],
                        [$none, '4×6×400 cm', 50000, 40, 10],
                    ],
                ],
            ],

            'Galvalum' => [
                [
                    'Hollow Galvalum',
                    'Hollow galvalum 2×4 cm untuk rangka plafon dan partisi. Ringan dan mudah dipotong dengan panjang 4 meter dan ketebalan 0,70mm.',
                    'batang',
                    ['length', 4, 5],
                    [
                        [$none, '2×4 cm', 18000, 120, 30],
                    ],
                ],
                [
                    'Kanal C',
                    'Baja ringan profil C untuk kuda-kuda dan rangka atap dengan panjang 6 meter dan ketebalan 0,70mm.',
                    'batang',
                    ['length', 6, 5],
                    [
                        [$none, '', 97000, 60, 15],
                    ],
                ],
                [
                    'Wall Angle',
                    'Profil siku untuk penahan tepi plafon gypsum di dinding dengan panjang 3 meter dan ketebalan 0,70mm.',
                    'batang',
                    ['length', 3, 5],
                    [
                        [$none, '', 11000, 200, 40],
                    ],
                ],
            ],

            'Pasir' => [
                [
                    'Pasir Lumajang',
                    'Pasir hitam Lumajang untuk cor beton dan plesteran. Dijual per colt dengan volume 1,2 m³.',
                    'colt',
                    ['volume', 1.2, 10],
                    [
                        [$none, '', 460000, 8, 2],
                    ],
                ],
                [
                    'Pasir Campur',
                    'Pasir campur untuk pasangan bata dan urugan. Dijual per colt dengan volume 1,2 m³.',
                    'colt',
                    ['volume', 1.2, 10],
                    [
                        [$none, '', 345000, 10, 2],
                    ],
                ],
                [
                    'Koral',
                    'Batu koral untuk campuran cor beton dan lantai kerja. Dijual per colt dengan volume 1,2 m³.',
                    'colt',
                    ['volume', 1.2, 10],
                    [
                        [$none, '', 460000, 6, 2],
                    ],
                ],
            ],

            'Pintu' => [
                [
                    'Pintu Kamar Mandi',
                    'Pintu kamar mandi, tersedia model polos bermerk Windsor dan model dengan kaca bulat bermerk Sun Door berbahan PVC.',
                    'buah',
                    null,
                    [
                        [$none, 'Polos', 250000, 12, 3],
                        [$none, 'Kaca Bulat', 300000, 8, 3],
                    ],
                ],
                [
                    'Pintu Kamar',
                    'Pintu untuk kamar tidur dan ruangan di dalam rumah dengan panjang 2 meter dan lebar 70cm.',
                    'buah',
                    null,
                    [
                        [$none, '', 250000, 10, 3],
                    ],
                ],
            ],

            'Lem' => [
                [
                    'Lem Rajawali',
                    'Lem perekat untuk pekerjaan pertukangan sehari-hari.',
                    'buah',
                    null,
                    [
                        ['Rajawali', '', 22000, 40, 10],
                    ],
                ],
                [
                    'Lem G',
                    'Lem cair cepat kering untuk karet, plastik, logam, dan keramik kecil.',
                    'buah',
                    null,
                    [
                        ['G', '', 8000, 150, 30],
                    ],
                ],
                [
                    'Lem Fox',
                    'Lem putih untuk kayu, triplek, dan kertas.',
                    'buah',
                    null,
                    [
                        ['Fox', '', 12000, 60, 15],
                    ],
                ],
            ],

            'Cat' => [
                [
                    'Cat Tembok 5 kg',
                    'Cat tembok interior berbahan dasar air, kemasan 5 kg. Tersedia dalam 66 pilihan warna Paragon.',
                    'kaleng',
                    ['area', 25, 10],
                    [
                        ['Paragon', 'Lavender Violet', 135000, 10, 8],
                        ['Paragon', 'Beauty Copalaba', 135000, 10, 8],
                        ['Paragon', 'Putih Metro', 135000, 10, 8],
                        ['Paragon', 'Putih Elite', 135000, 10, 8],
                        ['Paragon', 'AR Blue', 135000, 10, 8],
                        ['Paragon', 'Deep Blue', 135000, 10, 8],
                        ['Paragon', 'Ocean Blue', 135000, 10, 8],
                        ['Paragon', 'Sweet Blue', 135000, 10, 8],
                        ['Paragon', 'Merlin Blue', 135000, 10, 8],
                        ['Paragon', 'Silver White', 135000, 10, 8],
                        ['Paragon', 'Unique White', 135000, 10, 8],
                        ['Paragon', 'Putih Deo', 135000, 10, 8],
                        ['Paragon', 'Light Sky Blue', 135000, 10, 8],
                        ['Paragon', 'Green Ice', 135000, 10, 8],
                        ['Paragon', 'Mint', 135000, 10, 8],
                        ['Paragon', 'Diamond White', 135000, 10, 8],
                        ['Paragon', 'Diva Carrot', 135000, 10, 8],
                        ['Paragon', 'Beauty Fuschia', 135000, 10, 8],
                        ['Paragon', 'Light Rose Pink', 135000, 10, 8],
                        ['Paragon', 'Rose Pink', 135000, 10, 8],
                        ['Paragon', 'Barbie Doll', 135000, 10, 8],
                        ['Paragon', 'Luna Red', 135000, 10, 8],
                        ['Paragon', 'Stone Grey', 135000, 10, 8],
                        ['Paragon', 'Dark Pastel Grey', 135000, 10, 8],
                        ['Paragon', 'Pastel Grey', 135000, 10, 8],
                        ['Paragon', 'Cement', 135000, 10, 8],
                        ['Paragon', 'Silver Grey', 135000, 10, 8],
                        ['Paragon', 'Silex White', 135000, 10, 8],
                        ['Paragon', 'Apricot', 135000, 10, 8],
                        ['Paragon', 'Goby Sand', 135000, 10, 8],
                        ['Paragon', 'Orange', 135000, 10, 8],
                        ['Paragon', 'Blewah', 135000, 10, 8],
                        ['Paragon', 'Dark Yellow', 135000, 10, 8],
                        ['Paragon', 'Cream', 135000, 10, 8],
                        ['Paragon', 'Durian', 135000, 10, 8],
                        ['Paragon', 'Lime Tint', 135000, 10, 8],
                        ['Paragon', 'Sugar Cone', 135000, 10, 8],
                        ['Paragon', 'Chiffon', 135000, 10, 8],
                        ['Paragon', 'Apple White', 135000, 10, 8],
                        ['Paragon', 'Paper Moon', 135000, 10, 8],
                        ['Paragon', 'Marble White', 135000, 10, 8],
                        ['Paragon', 'Jasmine White', 135000, 10, 8],
                        ['Paragon', 'Vanilla White', 135000, 10, 8],
                        ['Paragon', 'Dark Green', 135000, 10, 8],
                        ['Paragon', 'Green Peace', 135000, 10, 8],
                        ['Paragon', 'Spring Green', 135000, 10, 8],
                        ['Paragon', 'Lemonade', 135000, 10, 8],
                        ['Paragon', 'Tropicana', 135000, 10, 8],
                        ['Paragon', 'Hard Green', 135000, 10, 8],
                        ['Paragon', 'Creamy White', 135000, 10, 8],
                        ['Paragon', 'Misty Green', 135000, 10, 8],
                        ['Paragon', 'Soft Blue', 135000, 10, 8],
                        ['Paragon', 'Dream Land', 135000, 10, 8],
                        ['Paragon', 'Leaf Green', 135000, 10, 8],
                        ['Paragon', 'Suede', 135000, 10, 8],
                        ['Paragon', 'Tile Red', 135000, 10, 8],
                        ['Paragon', 'Soft Tea', 135000, 10, 8],
                        ['Paragon', 'Ivory', 135000, 10, 8],
                        ['Paragon', 'Hibiscus', 135000, 10, 8],
                        ['Paragon', 'Firework', 135000, 10, 8],
                        ['Paragon', 'Orange Lady', 135000, 10, 8],
                        ['Paragon', 'Bright Orange', 135000, 10, 8],
                        ['Paragon', 'Golden Yellow', 135000, 10, 8],
                        ['Paragon', 'Golden Eye', 135000, 10, 8],
                        ['Paragon', 'Banana Yellow', 135000, 10, 8],
                        ['Paragon', 'Lime Yellow', 135000, 10, 8],
                    ],
                ],

                [
                    'Cat Kayu 1 kg',
                    'Cat kayu dan besi untuk pintu, kusen, dan pagar, kemasan 1 kg. Tersedia dalam 72 pilihan warna Avian.',
                    'kaleng',
                    ['area', 5, 10],
                    [
                        ['Avian', 'Kiwi', 85000, 10, 5],
                        ['Avian', 'Lime Green', 85000, 10, 5],
                        ['Avian', 'Bud Green', 85000, 10, 5],
                        ['Avian', 'Spring Green', 85000, 10, 5],
                        ['Avian', 'Aloe Vera', 85000, 10, 5],
                        ['Avian', 'Evergreen', 85000, 10, 5],
                        ['Avian', 'Pandan Green', 85000, 10, 5],
                        ['Avian', 'Laurel', 85000, 10, 5],
                        ['Avian', 'Mint', 85000, 10, 5],
                        ['Avian', 'Cobalt Green', 85000, 10, 5],
                        ['Avian', 'Salem Green', 85000, 10, 5],
                        ['Avian', 'Light Green', 85000, 10, 5],
                        ['Avian', 'Diamond Blue', 85000, 10, 5],
                        ['Avian', 'Lake Blue', 85000, 10, 5],
                        ['Avian', 'Ocean Blue', 85000, 10, 5],
                        ['Avian', 'Dark Green', 85000, 10, 5],
                        ['Avian', 'Bright Blue', 85000, 10, 5],
                        ['Avian', 'Sea Blue', 85000, 10, 5],
                        ['Avian', 'Deep Ocean', 85000, 10, 5],
                        ['Avian', 'Blue Royal', 85000, 10, 5],
                        ['Avian', 'Light Pink', 85000, 10, 5],
                        ['Avian', 'Candy Pink', 85000, 10, 5],
                        ['Avian', 'Orchid Violet', 85000, 10, 5],
                        ['Avian', 'Grape', 85000, 10, 5],
                        ['Avian', 'Twilight Blue', 85000, 10, 5],
                        ['Avian', 'Dover Grey', 85000, 10, 5],
                        ['Avian', 'Dove Grey', 85000, 10, 5],
                        ['Avian', 'Dark Grey', 85000, 10, 5],
                        ['Avian', 'Suede', 85000, 10, 5],
                        ['Avian', 'Leather', 85000, 10, 5],
                        ['Avian', 'Saddle Brown', 85000, 10, 5],
                        ['Avian', 'Super Black', 85000, 10, 5],
                        ['Avian', 'Banana', 85000, 10, 5],
                        ['Avian', 'Candy Brown', 85000, 10, 5],
                        ['Avian', 'Cinnamon', 85000, 10, 5],
                        ['Avian', 'Industrial Grey', 85000, 10, 5],
                        ['Avian', 'Silver Grey', 85000, 10, 5],
                        ['Avian', 'Cream', 85000, 10, 5],
                        ['Avian', 'Green', 85000, 10, 5],
                        ['Avian', 'Grey Green', 85000, 10, 5],
                        ['Avian', 'Light Blue', 85000, 10, 5],
                        ['Avian', 'Blue', 85000, 10, 5],
                        ['Avian', 'Mid Grey', 85000, 10, 5],
                        ['Avian', 'Black', 85000, 10, 5],
                        ['Avian', 'Crystal Blue', 85000, 10, 5],
                        ['Avian', 'Cassandra', 85000, 10, 5],
                        ['Avian', 'Creation', 85000, 10, 5],
                        ['Avian', 'Natural White', 85000, 10, 5],
                        ['Avian', 'Super White', 85000, 10, 5],
                        ['Avian', 'M White', 85000, 10, 5],
                        ['Avian', 'Broken White', 85000, 10, 5],
                        ['Avian', 'Pearl White', 85000, 10, 5],
                        ['Avian', 'Lunar Cream', 85000, 10, 5],
                        ['Avian', 'Golden Yellow', 85000, 10, 5],
                        ['Avian', 'Sunkist', 85000, 10, 5],
                        ['Avian', 'Lemonade', 85000, 10, 5],
                        ['Avian', 'Medium Yellow', 85000, 10, 5],
                        ['Avian', 'Pumpkin Orange', 85000, 10, 5],
                        ['Avian', 'Carrot', 85000, 10, 5],
                        ['Avian', 'Flame Orange', 85000, 10, 5],
                        ['Avian', 'Chile Red', 85000, 10, 5],
                        ['Avian', 'Vermillion', 85000, 10, 5],
                        ['Avian', 'Sunrise', 85000, 10, 5],
                        ['Avian', 'Mocha', 85000, 10, 5],
                        ['Avian', 'Light Mahogany', 85000, 10, 5],
                        ['Avian', 'Maroon', 85000, 10, 5],
                        ['Avian', 'Red Cherrywood', 85000, 10, 5],
                        ['Avian', 'Golden Brown', 85000, 10, 5],
                        ['Avian', 'Copra Brown', 85000, 10, 5],
                        ['Avian', 'Mahogany Brown', 85000, 10, 5],
                        ['Avian', 'Golden Honey', 85000, 10, 5],
                        ['Avian', 'Caramel Apple', 85000, 10, 5],
                    ],
                ],

                [
                    'Pernis 1 kg',
                    'Pernis bening untuk melapis dan mengilapkan permukaan kayu, kemasan 1 kg. Tersedia dalam 11 pilihan warna BOYO.',
                    'kaleng',
                    ['area', 6, 10],
                    [
                        ['BOYO', 'Vernis/Transparan', 105000, 10, 5],
                        ['BOYO', 'Kamper', 105000, 10, 5],
                        ['BOYO', 'Bengkirai', 105000, 10, 5],
                        ['BOYO', 'Anggur', 105000, 10, 5],
                        ['BOYO', 'Manggis', 105000, 10, 5],
                        ['BOYO', 'Cherry', 105000, 10, 5],
                        ['BOYO', 'Kurma', 105000, 10, 5],
                        ['BOYO', 'Walnut', 105000, 10, 5],
                        ['BOYO', 'Akasia', 105000, 10, 5],
                        ['BOYO', 'Sawo', 105000, 10, 5],
                        ['BOYO', 'Jati', 105000, 10, 5],
                    ],
                ],
            ],

            'Tiner' => [
                [
                    'Tiner A Special',
                    'Pengencer cat duco dan NC, hasilnya halus dan cepat kering.',
                    'botol',
                    null,
                    [
                        ['Srikaya Emas', '1 liter', 40000, 25, 6],
                    ],
                ],
                [
                    'Tiner B',
                    'Pengencer cat sintetis untuk kayu dan besi, juga untuk mencuci kuas.',
                    'botol',
                    null,
                    [
                        ['Srikaya Emas', '1 liter', 30000, 30, 8],
                        ['Srikaya Emas', '350 ml', 18500, 45, 10],
                    ],
                ],
            ],

            'Kuas' => [
                [
                    'Kuas Cat',
                    'Kuas cat untuk tembok, kayu, dan besi. Tersedia ukuran 2, 3, dan 4 inci.',
                    'buah',
                    null,
                    [
                        ['Eterna', '2 inci', 9500, 50, 10],
                        ['Eterna', '3 inci', 13000, 40, 10],
                        ['Eterna', '4 inci', 21000, 6, 10],
                    ],
                ],
            ],
        ];
    }
}
