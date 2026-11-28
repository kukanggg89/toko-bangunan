<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->restrictOnDelete();

            $table->foreignId('product_variant_id')
                  ->constrained('product_variants')
                  ->restrictOnDelete();

            $table->string('product_name', 150);
            $table->string('variant_label', 100)->nullable();
            $table->string('unit', 20);
            $table->unsignedInteger('price');
            $table->unsignedInteger('quantity');

            $table->timestamps();

            $table->unique(['order_id', 'product_variant_id']);
        });

        DB::statement("
            ALTER TABLE order_items
            ADD CONSTRAINT order_items_price_quantity_check
            CHECK (price > 0 AND quantity > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};