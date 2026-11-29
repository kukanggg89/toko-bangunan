<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('product_variant_id')
                ->constrained('product_variants')
                ->restrictOnDelete();

            $table->foreignId('order_id')
                ->nullable()
                ->constrained('orders')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('type', [
                'stock_in',
                'adjustment',
                'order',
                'cancellation',
            ]);

            $table->integer('quantity');

            $table->string('note', 255)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_variant_id', 'created_at']);

            $table->unique([
                'order_id',
                'product_variant_id',
                'type',
            ]);
        });

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_quantity_check
            CHECK (quantity <> 0)
        ');

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_reference_check
            CHECK (
                (
                    type IN ('order', 'cancellation')
                ) = (
                    order_id IS NOT NULL AND created_by IS NULL
                )
            )
        ");

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_reference_required_check
            CHECK (
                order_id IS NOT NULL OR created_by IS NOT NULL
            )
        ');

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_order_quantity_check
            CHECK (
                type <> 'order' OR quantity < 0
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_positive_quantity_check
            CHECK (
                type NOT IN ('stock_in', 'cancellation')
                OR quantity > 0
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_adjustment_note_check
            CHECK (
                type <> 'adjustment' OR note IS NOT NULL
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
