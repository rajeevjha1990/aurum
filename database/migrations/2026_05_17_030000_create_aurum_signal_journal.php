<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_signal_journal', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->enum('event_type', [
                'signal_generated',
                'signal_skipped',
                'signal_rejected',
                'signal_approved',
                'signal_distributed',
                'signal_executed',
                'signal_outcome',
                'pattern_weight_changed',
                'market_condition_change',
                'system_event',
            ]);
            $table->unsignedBigInteger('signal_id')->nullable();
            $table->string('symbol', 20)->default('XAUUSDc');
            $table->string('direction', 10)->nullable(); // buy/sell
            $table->decimal('price', 12, 5)->nullable();
            $table->decimal('confidence', 5, 2)->nullable();
            $table->json('indicators_snapshot')->nullable(); // RSI, MA, ATR etc
            $table->json('patterns_matched')->nullable(); // List of pattern keys
            $table->json('reasoning')->nullable(); // Why this decision
            $table->text('description')->nullable(); // Human-readable summary
            $table->enum('outcome', ['pending', 'win', 'loss', 'breakeven', 'cancelled'])->nullable();
            $table->bigInteger('pnl_usc')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('event_time');
            $table->timestamps();
            
            $table->index(['event_type', 'event_time']);
            $table->index('signal_id');
            $table->index('event_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_signal_journal');
    }
};
