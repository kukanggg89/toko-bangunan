<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_sale_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('store_sale_id')
                ->constrained('store_sales')
                ->restrictOnDelete();

            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            $table->string('product_name', 150);
            $table->string('variant_label', 160)->nullable();
            $table->string('unit_name', 20);
            $table->unsignedInteger('price');
            $table->unsignedInteger('quantity');

            $table->timestamps();

            $table->unique(['store_sale_id', 'product_variant_id']);
        });

        DB::statement('
            ALTER TABLE store_sale_items
            ADD CONSTRAINT store_sale_items_price_quantity_check
            CHECK (price > 0 AND quantity > 0)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('store_sale_items');
    }
};
