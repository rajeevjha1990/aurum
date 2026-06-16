<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_mt5_candles', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20);
            $table->string('timeframe', 10);
            $table->decimal('open', 10, 5);
            $table->decimal('high', 10, 5);
            $table->decimal('low', 10, 5);
            $table->decimal('close', 10, 5);
            $table->bigInteger('tick_volume')->default(0);
            $table->bigInteger('real_volume')->nullable();
            $table->integer('spread_pips')->nullable();
            $table->timestamp('candle_time');
            $table->timestamps();
            
            $table->unique(['symbol', 'timeframe', 'candle_time']);
            $table->index(['symbol', 'timeframe']);
            $table->index('candle_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_mt5_candles');
    }
};
