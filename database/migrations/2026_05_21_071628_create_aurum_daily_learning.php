<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_daily_learning', function (Blueprint $table) {
            $table->id();
            $table->date('learning_date')->unique();

            // Day summary
            $table->integer('signals_generated')->default(0);
            $table->integer('signals_resolved')->default(0);
            $table->integer('wins')->default(0);
            $table->integer('losses')->default(0);
            $table->decimal('win_rate', 5, 2)->default(0);
            $table->decimal('total_pnl_usc', 12, 2)->default(0);

            // Risk quality (MFE/MAE averages)
            $table->decimal('avg_mfe', 10, 2)->nullable();
            $table->decimal('avg_mae', 10, 2)->nullable();

            // Breakdowns — JSON
            $table->json('setup_breakdown')->nullable();   // trend/reversal/breakout/range -> win rate
            $table->json('pattern_movement')->nullable();   // kaunsa pattern badla
            $table->json('suggestions')->nullable();        // next-day suggestions

            // Highlights
            $table->string('best_signal_id', 50)->nullable();
            $table->string('worst_signal_id', 50)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_daily_learning');
    }
};