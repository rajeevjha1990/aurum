<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add outcome tracking columns to signals
        Schema::table('aurum_signals', function (Blueprint $table) {
            if (!Schema::hasColumn('aurum_signals', 'outcome')) {
                $table->enum('outcome', ['pending', 'win', 'loss', 'expired', 'cancelled'])->default('pending')->after('status');
            }
            if (!Schema::hasColumn('aurum_signals', 'outcome_price')) {
                $table->decimal('outcome_price', 12, 5)->nullable()->after('outcome');
            }
            if (!Schema::hasColumn('aurum_signals', 'outcome_pnl_usc')) {
                $table->bigInteger('outcome_pnl_usc')->nullable()->after('outcome_price');
            }
            if (!Schema::hasColumn('aurum_signals', 'outcome_at')) {
                $table->timestamp('outcome_at')->nullable()->after('outcome_pnl_usc');
            }
            if (!Schema::hasColumn('aurum_signals', 'linked_trade_id')) {
                $table->unsignedBigInteger('linked_trade_id')->nullable()->after('outcome_at');
            }
        });
        
        // Pattern definitions (named patterns we track)
        Schema::create('aurum_trade_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('pattern_key', 100)->unique(); // e.g. "rsi_oversold_buy"
            $table->string('pattern_name', 200);
            $table->text('description')->nullable();
            $table->json('conditions'); // Condition matching rules
            $table->decimal('weight', 5, 2)->default(1.00); // 0-2 (admin adjusts)
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(0);
            $table->timestamps();
        });
        
        // Performance tracking per pattern
        Schema::create('aurum_pattern_performance', function (Blueprint $table) {
            $table->id();
            $table->string('pattern_key', 100);
            $table->string('direction', 10); // buy, sell
            $table->string('timeframe', 10); // M5, M15, H1 etc
            $table->integer('total_signals')->default(0);
            $table->integer('total_wins')->default(0);
            $table->integer('total_losses')->default(0);
            $table->decimal('win_rate', 5, 2)->default(0); // 0-100
            $table->bigInteger('total_pnl_usc')->default(0);
            $table->bigInteger('avg_win_usc')->default(0);
            $table->bigInteger('avg_loss_usc')->default(0);
            $table->decimal('profit_factor', 6, 2)->default(0);
            $table->decimal('expectancy_usc', 12, 2)->default(0);
            $table->timestamp('last_updated_at')->nullable();
            $table->timestamps();
            
            $table->unique(['pattern_key', 'direction', 'timeframe']);
        });
        
        // User manual trade context (for learning from successful trades)
        Schema::create('aurum_user_trade_contexts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('virtual_trade_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->json('indicator_snapshot'); // RSI, MA, MACD etc at trade time
            $table->json('market_context'); // Trend, volume, volatility
            $table->json('detected_patterns')->nullable(); // Which patterns matched
            $table->string('trade_outcome', 20)->nullable(); // win/loss/pending
            $table->bigInteger('trade_pnl_usc')->nullable();
            $table->timestamps();
            
            $table->index('virtual_trade_id');
            $table->index('aurum_user_id');
        });
        
        // Indicator snapshots (raw data for analysis)
        Schema::create('aurum_market_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20);
            $table->decimal('price', 12, 5);
            $table->json('indicators'); // RSI, MA, MACD, BB, etc
            $table->json('candle_pattern')->nullable(); // doji, hammer, etc
            $table->string('trend_direction', 20)->nullable(); // bullish, bearish, sideways
            $table->decimal('volatility', 10, 5)->nullable();
            $table->timestamp('captured_at');
            
            $table->index(['symbol', 'captured_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_market_snapshots');
        Schema::dropIfExists('aurum_user_trade_contexts');
        Schema::dropIfExists('aurum_pattern_performance');
        Schema::dropIfExists('aurum_trade_patterns');
        
        Schema::table('aurum_signals', function (Blueprint $table) {
            foreach (['outcome', 'outcome_price', 'outcome_pnl_usc', 'outcome_at', 'linked_trade_id'] as $col) {
                if (Schema::hasColumn('aurum_signals', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
