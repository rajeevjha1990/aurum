<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. User Trade Settings
        Schema::create('aurum_user_trade_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id')->unique();
            $table->boolean('auto_trade_enabled')->default(false);
            $table->decimal('auto_trade_lot_size', 8, 4)->default(0.01);
            $table->bigInteger('margin_call_threshold_usc')->default(50000);
            $table->bigInteger('max_daily_loss_usc')->default(500000);
            $table->bigInteger('max_single_trade_usc')->default(100000);
            $table->integer('max_trades_per_day')->default(20);
            $table->boolean('include_in_pool')->default(true);
            $table->boolean('trading_blocked')->default(false);
            $table->timestamp('auto_trade_started_at')->nullable();
            $table->timestamp('last_blocked_at')->nullable();
            $table->timestamps();
            
            $table->index('auto_trade_enabled');
        });
        
        // 2. User Trade Orders (queue for EA execution)
        Schema::create('aurum_user_trade_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('magic_number')->unique();
            $table->enum('order_type', ['buy', 'sell']);
            $table->string('symbol', 20)->default('XAUUSDc');
            $table->decimal('lot_size', 8, 4);
            $table->decimal('price_request', 12, 5)->nullable();
            $table->decimal('sl_price', 12, 5)->nullable();
            $table->decimal('tp_price', 12, 5)->nullable();
            $table->bigInteger('margin_required_usc');
            $table->enum('status', ['pending', 'sent_to_ea', 'executed', 'failed', 'cancelled'])->default('pending');
            $table->bigInteger('mt5_ticket')->nullable();
            $table->decimal('execution_price', 12, 5)->nullable();
            $table->text('error_message')->nullable();
            $table->enum('source_type', ['user_manual', 'auto_signal', 'admin_copy'])->default('user_manual');
            $table->unsignedBigInteger('source_signal_id')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
            $table->index('aurum_user_id');
        });
        
        // 3. Virtual Trades
        Schema::create('aurum_virtual_trades', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('order_id')->nullable();
            $table->bigInteger('magic_number')->unique();
            $table->bigInteger('mt5_ticket')->nullable();
            $table->enum('trade_type', ['buy', 'sell']);
            $table->string('symbol', 20)->default('XAUUSDc');
            $table->decimal('lot_size', 8, 4);
            $table->decimal('entry_price', 12, 5);
            $table->decimal('current_price', 12, 5)->nullable();
            $table->decimal('exit_price', 12, 5)->nullable();
            $table->decimal('sl_price', 12, 5)->nullable();
            $table->decimal('tp_price', 12, 5)->nullable();
            $table->bigInteger('margin_locked_usc');
            $table->bigInteger('floating_pnl_usc')->default(0);
            $table->bigInteger('pnl_usc')->default(0);
            $table->bigInteger('fee_usc')->default(0);
            $table->bigInteger('net_pnl_usc')->default(0);
            $table->enum('status', ['open', 'closed_tp', 'closed_sl', 'closed_manual', 'closed_admin', 'closed_margin_call'])->default('open');
            $table->enum('source_type', ['user_manual', 'auto_signal', 'admin_copy', 'pool'])->default('user_manual');
            $table->unsignedBigInteger('source_signal_id')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('last_price_update_at')->nullable();
            $table->text('close_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['aurum_user_id', 'status']);
            $table->index('mt5_ticket');
        });
        
        // 4. User Daily Stats
        Schema::create('aurum_user_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->date('trade_date');
            $table->integer('total_trades')->default(0);
            $table->integer('open_trades')->default(0);
            $table->bigInteger('total_pnl_usc')->default(0);
            $table->bigInteger('total_loss_usc')->default(0);
            $table->bigInteger('total_profit_usc')->default(0);
            $table->bigInteger('total_fees_usc')->default(0);
            $table->boolean('loss_limit_reached')->default(false);
            $table->boolean('trade_limit_reached')->default(false);
            $table->timestamps();
            
            $table->unique(['aurum_user_id', 'trade_date']);
        });
        
        // 5. Margin Watcher Log
        Schema::create('aurum_margin_watcher_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('balance_usc');
            $table->bigInteger('floating_pnl_usc');
            $table->bigInteger('projected_balance_usc');
            $table->bigInteger('threshold_usc');
            $table->boolean('action_triggered')->default(false);
            $table->integer('trades_closed')->default(0);
            $table->json('closed_tickets')->nullable();
            $table->timestamp('checked_at');
            $table->timestamps();
            
            $table->index(['aurum_user_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_margin_watcher_log');
        Schema::dropIfExists('aurum_user_daily_stats');
        Schema::dropIfExists('aurum_virtual_trades');
        Schema::dropIfExists('aurum_user_trade_orders');
        Schema::dropIfExists('aurum_user_trade_settings');
    }
};
