<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->foreignId('product_variant_id')
                  ->constrained('product_variants')
                  ->cascadeOnDelete();

            $table->unsignedInteger('quantity');
            $table->boolean('edited_via_share')->default(false);

            $table->timestamps();

            $table->unique(['user_id', 'product_variant_id']);
        });

        DB::statement("
            ALTER TABLE cart_items
            ADD CONSTRAINT cart_items_quantity_check
            CHECK (quantity > 0)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};