<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_sales', function (Blueprint $table) {
            $table->id();
            $table->string('sale_number', 30)->unique();

            $table->enum('payment_method', [
                'cash',
                'transfer',
            ])->default('cash');

            $table->string('customer_name', 100)->nullable();
            $table->string('customer_phone', 20)->nullable();
            $table->string('note', 255)->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_reason', 255)->nullable();

            $table->timestamps();
        });

        DB::statement('
            ALTER TABLE store_sales
            ADD CONSTRAINT store_sales_cancel_check
            CHECK (
                (cancelled_at IS NULL) = (cancel_reason IS NULL)
            )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('store_sales');
    }
};
