<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Signals (from Python ML predictor)
        Schema::create('aurum_signals', function (Blueprint $table) {
            $table->id();
            $table->string('signal_id', 50)->unique();
            $table->string('symbol', 10)->default('XAUUSD');
            $table->string('timeframe', 10)->default('M15');
            $table->enum('direction', ['BUY', 'SELL']);
            $table->decimal('entry_price', 10, 5);
            $table->decimal('sl_price', 10, 5);
            $table->decimal('tp_price', 10, 5);
            $table->decimal('confidence', 5, 4);
            $table->integer('brain_agreement')->default(0);
            $table->decimal('atr_value', 10, 5)->nullable();
            $table->decimal('rr_ratio', 5, 2)->nullable();
            $table->enum('status', ['pending', 'executed', 'rejected', 'expired'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->json('market_context')->nullable();
            $table->json('feature_vector')->nullable();
            $table->unsignedBigInteger('matched_pattern_id')->nullable();
            $table->timestamp('signal_time');
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            
            $table->index('status');
            $table->index('direction');
            $table->index('signal_time');
            $table->index('matched_pattern_id');
        });

        // Brain Outputs (3 brains per signal)
        Schema::create('aurum_signal_brain_outputs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('signal_id');
            $table->enum('brain_type', ['tactical', 'contextual', 'pattern']);
            $table->enum('prediction', ['BUY', 'SELL', 'HOLD']);
            $table->decimal('confidence', 5, 4);
            $table->decimal('weight', 5, 4)->default(1);
            $table->json('details')->nullable();
            $table->timestamps();
            
            $table->foreign('signal_id')->references('id')->on('aurum_signals')->onDelete('cascade');
            $table->index('brain_type');
        });

        // Patterns (learned from manual trades)
        Schema::create('aurum_patterns', function (Blueprint $table) {
            $table->id();
            $table->string('pattern_id', 50)->unique();
            $table->string('name', 100);
            $table->enum('status', ['candidate', 'active', 'rejected', 'archived'])->default('candidate');
            $table->json('feature_vector');
            $table->decimal('confidence_threshold', 5, 4)->default(0.85);
            $table->integer('match_count')->default(0);
            $table->integer('win_count')->default(0);
            $table->integer('loss_count')->default(0);
            $table->decimal('win_rate', 5, 2)->default(0);
            $table->decimal('avg_pnl_usdt', 10, 2)->default(0);
            $table->bigInteger('total_pnl_usc')->default(0);
            $table->boolean('admin_visible_only')->default(true);
            $table->unsignedBigInteger('source_trade_id')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            
            $table->foreign('approved_by')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
        });

        // Pattern Matches (when signal matches pattern)
        Schema::create('aurum_pattern_matches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pattern_id');
            $table->unsignedBigInteger('signal_id')->nullable();
            $table->decimal('similarity_score', 5, 4);
            $table->enum('outcome', ['pending', 'win', 'loss', 'breakeven'])->default('pending');
            $table->bigInteger('pnl_usc')->default(0);
            $table->timestamps();
            
            $table->foreign('pattern_id')->references('id')->on('aurum_patterns')->onDelete('cascade');
            $table->foreign('signal_id')->references('id')->on('aurum_signals')->onDelete('set null');
            $table->index('outcome');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_pattern_matches');
        Schema::dropIfExists('aurum_patterns');
        Schema::dropIfExists('aurum_signal_brain_outputs');
        Schema::dropIfExists('aurum_signals');
    }
};
