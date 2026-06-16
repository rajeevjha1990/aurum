<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_signal_watch', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('signal_id');
            $table->string('group_used', 120)->nullable();
            $table->decimal('confirm_price', 10, 5);
            $table->decimal('exit_price', 10, 5);
            $table->decimal('trade_sl_price', 10, 5);
            $table->enum('watch_status', ['watching', 'executed', 'missed', 'cancelled'])->default('watching');
            $table->unsignedBigInteger('linked_queue_id')->nullable();
            $table->timestamp('watching_at')->useCurrent();
            $table->timestamp('executed_at')->nullable();
            $table->timestamp('missed_at')->nullable();
            $table->timestamps();

            $table->unique('signal_id');
            $table->index('watch_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_signal_watch');
    }
};
