<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->string('order_number', 30)->unique();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->enum('fulfillment_method', [
                'delivery',
                'pickup',
            ])->default('delivery');

            $table->string('recipient_name', 100);
            $table->string('recipient_phone', 20);

            $table->text('shipping_address')->nullable();

            $table->decimal('shipping_latitude', 9, 6)->nullable();
            $table->decimal('shipping_longitude', 9, 6)->nullable();

            $table->decimal('shipping_distance_km', 5, 2)->nullable();

            $table->unsignedInteger('shipping_fee');

            $table->string('note', 255)->nullable();

            $table->dateTime('payment_due_at');

            $table->date('pickup_date')->nullable();

            $table->date('estimated_arrival')->nullable();

            $table->timestamps();

            $table->index('user_id');
            $table->index('payment_due_at');
        });

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_latitude_check
            CHECK (shipping_latitude BETWEEN -90 AND 90)
        ');

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_longitude_check
            CHECK (shipping_longitude BETWEEN -180 AND 180)
        ');

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_distance_check
            CHECK (shipping_distance_km >= 0)
        ');

        DB::statement("
            ALTER TABLE orders
            ADD CONSTRAINT orders_delivery_details_check
            CHECK (
                fulfillment_method = 'pickup'
                OR (
                    shipping_address IS NOT NULL
                    AND shipping_latitude IS NOT NULL
                    AND shipping_longitude IS NOT NULL
                    AND shipping_distance_km IS NOT NULL
                    AND pickup_date IS NULL
                )
            )
        ");

        DB::statement("
            ALTER TABLE orders
            ADD CONSTRAINT orders_pickup_details_check
            CHECK (
                fulfillment_method = 'delivery'
                OR (
                    shipping_address IS NULL
                    AND shipping_latitude IS NULL
                    AND shipping_longitude IS NULL
                    AND shipping_distance_km IS NULL
                    AND shipping_fee = 0
                    AND pickup_date IS NOT NULL
                    AND estimated_arrival IS NULL
                )
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
