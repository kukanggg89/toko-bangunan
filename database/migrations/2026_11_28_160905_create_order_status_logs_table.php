<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->restrictOnDelete();

            $table->enum('status', [
                'awaiting_payment',
                'awaiting_confirmation',
                'processing',
                'shipped',
                'ready_for_pickup',
                'completed',
                'cancelled',
            ]);

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('note', 255)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
    }
};
