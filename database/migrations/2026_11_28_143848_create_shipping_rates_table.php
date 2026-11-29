<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->decimal('max_distance_km', 5, 2)->unique();
            $table->unsignedInteger('fee');
            $table->unsignedTinyInteger('estimated_days')->default(1);
            $table->timestamps();
        });

        DB::statement('
            ALTER TABLE shipping_rates
            ADD CONSTRAINT shipping_rates_estimated_days_check
            CHECK (estimated_days >= 1)
        ');

        DB::statement('
            ALTER TABLE shipping_rates
            ADD CONSTRAINT shipping_rates_max_distance_check
            CHECK (max_distance_km > 0)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_rates');
    }
};
