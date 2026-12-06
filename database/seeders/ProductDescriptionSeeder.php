<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductDescriptionSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = (new CatalogSeeder)->catalog();

        foreach ($catalog as $products) {
            foreach ($products as [$productName, $description]) {
                Product::where('slug', Str::slug($productName))
                    ->update([
                        'description' => $description,
                    ]);
            }
        }
    }
}
