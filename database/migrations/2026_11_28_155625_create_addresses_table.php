<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                  ->constrained('users')
                  ->cascadeOnDelete();

            $table->string('label', 50);
            $table->string('recipient_name', 100);
            $table->string('phone', 20);
            $table->text('street');
            $table->decimal('latitude', 9, 6);
            $table->decimal('longitude', 9, 6);
            $table->string('postal_code', 10)->nullable();
            $table->string('notes', 255)->nullable();
            $table->boolean('is_default')->default(false);

            $table->unsignedTinyInteger('default_flag')
                ->nullable()
                ->storedAs('IF(is_default, 1, NULL)');

            $table->timestamps();

            $table->index('user_id');
            $table->unique(['user_id', 'default_flag']);
        });

        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT addresses_latitude_check
            CHECK (latitude BETWEEN -90 AND 90)
        ");

        DB::statement("
            ALTER TABLE addresses
            ADD CONSTRAINT addresses_longitude_check
            CHECK (longitude BETWEEN -180 AND 180)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};