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

            $table->foreignId('store_sale_id')
                ->nullable()
                ->constrained('store_sales')
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('type', [
                'stock_in',
                'adjustment',
                'order',
                'store_sale',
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

            $table->unique([
                'store_sale_id',
                'product_variant_id',
                'type',
            ]);
        });

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_quantity_check
            CHECK (quantity <> 0)
        ');

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_single_source_check
            CHECK (
                order_id IS NULL OR store_sale_id IS NULL
            )
        ');

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_reference_check
            CHECK (
                (
                    type IN ('order', 'store_sale', 'cancellation')
                ) = (
                    order_id IS NOT NULL OR store_sale_id IS NOT NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_source_type_check
            CHECK (
                (type <> 'order' OR order_id IS NOT NULL)
                AND (type <> 'store_sale' OR store_sale_id IS NOT NULL)
            )
        ");

        DB::statement('
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_reference_required_check
            CHECK (
                (order_id IS NULL AND store_sale_id IS NULL)
                = (created_by IS NOT NULL)
            )
        ');

        DB::statement("
            ALTER TABLE stock_movements
            ADD CONSTRAINT stock_movements_outgoing_quantity_check
            CHECK (
                type NOT IN ('order', 'store_sale') OR quantity < 0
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
