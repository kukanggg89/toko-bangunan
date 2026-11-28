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

            $table->string('size', 50)->default('');
            $table->unsignedInteger('price');
            $table->unsignedInteger('min_stock')->default(0);
            $table->decimal('coverage_sqm', 7, 3)->nullable();
            $table->unsignedTinyInteger('waste_percent')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['product_id', 'brand_id', 'size']);
            $table->index('is_active');
        });

        DB::statement("
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_price_check
            CHECK (price > 0)
        ");

        DB::statement("
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_coverage_check
            CHECK (coverage_sqm IS NULL OR coverage_sqm > 0)
        ");

        DB::statement("
            ALTER TABLE product_variants
            ADD CONSTRAINT product_variants_waste_check
            CHECK (waste_percent <= 50)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};