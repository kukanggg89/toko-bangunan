<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Services\ProductImageService;
use Illuminate\Database\Seeder;

class ProductImageSeeder extends Seeder
{
    private const SOURCE_DIRECTORY = 'seeders/images/products';

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function run(ProductImageService $images): void
    {
        foreach (Product::all() as $product) {
            $source = $this->sourceFor($product->slug);

            if ($source !== null) {
                $product->images()->updateOrCreate(['path' => $images->store($source, $product->slug), 'sort_order' => 0]);
            }
        }
    }

    private function sourceFor(string $slug): ?string
    {
        return collect(self::EXTENSIONS)
            ->map(fn (string $extension): string => database_path(self::SOURCE_DIRECTORY."/{$slug}.{$extension}"))
            ->first(fn (string $path): bool => is_file($path));
    }
}
