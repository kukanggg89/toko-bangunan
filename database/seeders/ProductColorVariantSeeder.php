<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductColorVariantSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            [
                'product' => 'Cat Tembok 5 kg',
                'brand' => 'Paragon',
                'price' => 135000,
                'colors' => [
                    'Lavender Violet',
                    'Beauty Copalaba',
                    'Putih Metro',
                    'Putih Elite',
                    'AR Blue',
                    'Deep Blue',
                    'Ocean Blue',
                    'Sweet Blue',
                    'Merlin Blue',
                    'Silver White',
                    'Unique White',
                    'Putih Deo',
                    'Light Sky Blue',
                    'Green Ice',
                    'Mint',
                    'Diamond White',
                    'Diva Carrot',
                    'Beauty Fuschia',
                    'Light Rose Pink',
                    'Rose Pink',
                    'Barbie Doll',
                    'Luna Red',
                    'Stone Grey',
                    'Dark Pastel Grey',
                    'Pastel Grey',
                    'Cement',
                    'Silver Grey',
                    'Silex White',
                    'Apricot',
                    'Goby Sand',
                    'Orange',
                    'Blewah',
                    'Dark Yellow',
                    'Cream',
                    'Durian',
                    'Lime Tint',
                    'Sugar Cone',
                    'Chiffon',
                    'Apple White',
                    'Paper Moon',
                    'Marble White',
                    'Jasmine White',
                    'Vanilla White',
                    'Dark Green',
                    'Green Peace',
                    'Spring Green',
                    'Lemonade',
                    'Tropicana',
                    'Hard Green',
                    'Creamy White',
                    'Misty Green',
                    'Soft Blue',
                    'Dream Land',
                    'Leaf Green',
                    'Suede',
                    'Tile Red',
                    'Soft Tea',
                    'Ivory',
                    'Hibiscus',
                    'Firework',
                    'Orange Lady',
                    'Bright Orange',
                    'Golden Yellow',
                    'Golden Eye',
                    'Banana Yellow',
                    'Lime Yellow',
                ],
            ],
            [
                'product' => 'Cat Kayu 1 kg',
                'brand' => 'Avian',
                'price' => 85000,
                'colors' => [
                    'Kiwi',
                    'Lime Green',
                    'Bud Green',
                    'Spring Green',
                    'Aloe Vera',
                    'Evergreen',
                    'Pandan Green',
                    'Laurel',
                    'Mint',
                    'Cobalt Green',
                    'Salem Green',
                    'Light Green',
                    'Diamond Blue',
                    'Lake Blue',
                    'Ocean Blue',
                    'Dark Green',
                    'Bright Blue',
                    'Sea Blue',
                    'Deep Ocean',
                    'Blue Royal',
                    'Light Pink',
                    'Candy Pink',
                    'Orchid Violet',
                    'Grape',
                    'Twilight Blue',
                    'Dover Grey',
                    'Dove Grey',
                    'Dark Grey',
                    'Suede',
                    'Leather',
                    'Saddle Brown',
                    'Super Black',
                    'Banana',
                    'Candy Brown',
                    'Cinnamon',
                    'Industrial Grey',
                    'Silver Grey',
                    'Cream',
                    'Green',
                    'Grey Green',
                    'Light Blue',
                    'Blue',
                    'Mid Grey',
                    'Black',
                    'Crystal Blue',
                    'Cassandra',
                    'Creation',
                    'Natural White',
                    'Super White',
                    'M White',
                    'Broken White',
                    'Pearl White',
                    'Lunar Cream',
                    'Golden Yellow',
                    'Sunkist',
                    'Lemonade',
                    'Medium Yellow',
                    'Pumpkin Orange',
                    'Carrot',
                    'Flame Orange',
                    'Chile Red',
                    'Vermillion',
                    'Sunrise',
                    'Mocha',
                    'Light Mahogany',
                    'Maroon',
                    'Red Cherrywood',
                    'Golden Brown',
                    'Copra Brown',
                    'Mahogany Brown',
                    'Golden Honey',
                    'Caramel Apple',
                ],
            ],
            [
                'product' => 'Pernis 1 kg',
                'brand' => 'BOYO',
                'price' => 105000,
                'colors' => [
                    'Vernis/Transparan',
                    'Kamper',
                    'Bengkirai',
                    'Anggur',
                    'Manggis',
                    'Cherry',
                    'Kurma',
                    'Walnut',
                    'Akasia',
                    'Sawo',
                    'Jati',
                ],
            ],
        ];

        $ownerId = User::where('role', 'owner')->value('id');

        if ($ownerId === null) {
            throw new \RuntimeException('Akun owner belum ditemukan.');
        }

        DB::transaction(function () use ($definitions, $ownerId): void {
            $defaultUnit = Unit::firstOrCreate([
                'name' => 'kaleng',
            ]);

            foreach ($definitions as $definition) {
                $product = Product::where(
                    'slug',
                    Str::slug($definition['product'])
                )->firstOrFail();

                // Ambil konfigurasi dari varian produk yang sudah ada.
                $template = $product->variants()->first();

                $unitId = $template?->unit_id ?? $defaultUnit->id;
                $minStock = $template?->min_stock ?? 0;
                $calculatorBasis = $template?->calculator_basis;
                $capacity = $template?->capacity_per_unit;
                $wastePercent = $template?->waste_percent ?? 0;

                // Nonaktifkan varian lama tanpa menghapus riwayat stok.
                $product->variants()->update([
                    'is_active' => false,
                ]);

                // Ambil atau buat merek.
                $brand = Brand::firstOrCreate([
                    'name' => $definition['brand'],
                ]);

                // Samakan penulisan nama merek.
                if ($brand->name !== $definition['brand']) {
                    $brand->update([
                        'name' => $definition['brand'],
                    ]);
                }

                // Hilangkan warna duplikat.
                $colors = array_values(
                    array_unique($definition['colors'])
                );

                foreach ($colors as $color) {
                    $variant = $product->variants()->updateOrCreate(
                        [
                            'brand_id' => $brand->id,
                            'variant_name' => $color,
                        ],
                        [
                            'unit_id' => $unitId,
                            'price' => $definition['price'],
                            'min_stock' => $minStock,
                            'calculator_basis' => $calculatorBasis,
                            'capacity_per_unit' => $capacity,
                            'waste_percent' => $wastePercent,
                            'is_active' => true,
                        ]
                    );

                    // Berikan stok awal 10 jika belum memiliki riwayat stok.
                    if (! $variant->stockMovements()->exists()) {
                        $variant->stockMovements()->create([
                            'created_by' => $ownerId,
                            'type' => 'stock_in',
                            'quantity' => 10,
                            'note' => 'Stok awal varian warna',
                        ]);
                    }
                }

                $this->command->info(
                    $definition['product'].' - '.$definition['brand']
                    .': '.count($colors).' warna berhasil diproses.'
                );
            }
        });
    }
}
