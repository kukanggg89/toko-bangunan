<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                  ->constrained('orders')
                  ->restrictOnDelete();

            $table->string('proof_path', 255);
            $table->string('sender_name', 100)->nullable();

            $table->enum('status', [
                'pending',
                'confirmed',
                'rejected'
            ])->default('pending');

            $table->string('owner_note', 255)->nullable();

            $table->foreignId('verified_by')
                  ->nullable()
                  ->constrained('users')
                  ->restrictOnDelete();

            $table->dateTime('verified_at')->nullable();

            $table->unsignedTinyInteger('active_flag')
                  ->nullable()
                  ->storedAs("IF(status IN ('pending', 'confirmed'), 1, NULL)");

            $table->timestamps();

            $table->index('order_id');
            $table->unique(['order_id', 'active_flag']);
        });

        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_verifier_check
            CHECK (
                (verified_by IS NULL) = (verified_at IS NULL)
            )
        ");

        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_verification_status_check
            CHECK (
                (status = 'pending') = (verified_at IS NULL)
            )
        ");

        DB::statement("
            ALTER TABLE payments
            ADD CONSTRAINT payments_rejected_note_check
            CHECK (
                status <> 'rejected' OR owner_note IS NOT NULL
            )
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};