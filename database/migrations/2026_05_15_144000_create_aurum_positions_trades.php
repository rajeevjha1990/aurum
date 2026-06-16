<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Positions (currently open)
        Schema::create('aurum_positions', function (Blueprint $table) {
            $table->id();
            $table->string('position_id', 50)->unique();
            $table->string('ticket', 50)->nullable()->unique();
            $table->unsignedBigInteger('signal_id')->nullable();
            $table->unsignedBigInteger('pool_id')->nullable();
            $table->string('symbol', 10)->default('XAUUSD');
            $table->enum('direction', ['BUY', 'SELL']);
            $table->enum('source', ['ml_signal', 'manual', 'pattern'])->default('ml_signal');
            $table->decimal('entry_price', 10, 5);
            $table->decimal('current_price', 10, 5)->nullable();
            $table->decimal('sl_price', 10, 5);
            $table->decimal('tp_price', 10, 5);
            $table->decimal('lot_size', 8, 2);
            $table->bigInteger('risk_amount_usc');
            $table->bigInteger('potential_reward_usc');
            $table->bigInteger('current_pnl_usc')->default(0);
            $table->decimal('current_pnl_pct', 6, 2)->default(0);
            $table->enum('status', ['opening', 'open', 'closing', 'closed', 'failed'])->default('opening');
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            
            $table->foreign('signal_id')->references('id')->on('aurum_signals')->onDelete('set null');
            $table->foreign('pool_id')->references('id')->on('aurum_pools')->onDelete('set null');
            $table->index('status');
            $table->index('direction');
            $table->index('source');
            $table->index('opened_at');
        });

        // Position Participants (multi-user pool · who has share in this position)
        Schema::create('aurum_position_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('position_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->decimal('share_percent', 5, 2);
            $table->bigInteger('contribution_usc');
            $table->bigInteger('pnl_usc')->default(0);
            $table->bigInteger('balance_locked_usc');
            $table->timestamps();
            
            $table->foreign('position_id')->references('id')->on('aurum_positions')->onDelete('cascade');
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->unique(['position_id', 'aurum_user_id']);
        });

        // Closed Trades History
        Schema::create('aurum_trades', function (Blueprint $table) {
            $table->id();
            $table->string('trade_id', 50)->unique();
            $table->unsignedBigInteger('position_id')->nullable();
            $table->unsignedBigInteger('signal_id')->nullable();
            $table->unsignedBigInteger('pool_id')->nullable();
            $table->string('symbol', 10)->default('XAUUSD');
            $table->enum('direction', ['BUY', 'SELL']);
            $table->enum('source', ['ml_signal', 'manual', 'pattern'])->default('ml_signal');
            $table->decimal('entry_price', 10, 5);
            $table->decimal('exit_price', 10, 5);
            $table->decimal('sl_price', 10, 5);
            $table->decimal('tp_price', 10, 5);
            $table->decimal('lot_size', 8, 2);
            $table->enum('close_reason', ['tp_hit', 'sl_hit', 'manual_close', 'admin_close', 'timeout', 'breakeven']);
            $table->bigInteger('gross_pnl_usc');
            $table->bigInteger('fee_usc')->default(0);
            $table->bigInteger('commission_usc')->default(0);
            $table->bigInteger('net_pnl_usc');
            $table->enum('outcome', ['win', 'loss', 'breakeven']);
            $table->decimal('rr_realized', 5, 2)->nullable();
            $table->integer('duration_seconds')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at');
            $table->timestamps();
            
            $table->foreign('position_id')->references('id')->on('aurum_positions')->onDelete('set null');
            $table->foreign('signal_id')->references('id')->on('aurum_signals')->onDelete('set null');
            $table->foreign('pool_id')->references('id')->on('aurum_pools')->onDelete('set null');
            $table->index('outcome');
            $table->index('direction');
            $table->index('source');
            $table->index('closed_at');
        });

        // Trade Participants (P&L split per user)
        Schema::create('aurum_trade_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('trade_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->decimal('share_percent', 5, 2);
            $table->bigInteger('contribution_usc');
            $table->bigInteger('gross_pnl_usc');
            $table->bigInteger('fee_usc')->default(0);
            $table->bigInteger('net_pnl_usc');
            $table->timestamps();
            
            $table->foreign('trade_id')->references('id')->on('aurum_trades')->onDelete('cascade');
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->unique(['trade_id', 'aurum_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_trade_participants');
        Schema::dropIfExists('aurum_trades');
        Schema::dropIfExists('aurum_position_participants');
        Schema::dropIfExists('aurum_positions');
    }
};
