<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->foreignId('brand_id')
                ->constrained('brands')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            $table->string('variant_name', 50)->default('');
            $table->unsignedInteger('price');
            $table->unsignedInteger('min_stock')->default(0);
            $table->enum('calculator_basis', [
                'area',
                'length',
                'volume',
            ])->nullable();
            $table->decimal('capacity_per_unit', 7, 3)->nullable();
            $table->unsignedTinyInteger('waste_percent')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['product_id', 'brand_id', 'variant_name']);
            $table->index('is_active');
        });

        DB::statement('
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_price_check
            CHECK (price > 0)
        ');

        DB::statement('
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_calculator_pair_check
            CHECK ((calculator_basis IS NULL) = (capacity_per_unit IS NULL))
        ');

        DB::statement('
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_capacity_check
            CHECK (capacity_per_unit IS NULL OR capacity_per_unit > 0)
        ');

        DB::statement('
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_waste_check
            CHECK (waste_percent <= 50)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
