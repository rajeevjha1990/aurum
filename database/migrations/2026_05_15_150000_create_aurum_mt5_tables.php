<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Latest bid/ask cache
        Schema::create('aurum_mt5_ticks', function (Blueprint $table) {
            $table->id();
            $table->string('symbol', 20);
            $table->decimal('bid', 10, 5);
            $table->decimal('ask', 10, 5);
            $table->decimal('spread_pips', 6, 2);
            $table->timestamp('tick_time');
            $table->timestamp('received_at')->useCurrent();
            $table->index('symbol');
            $table->index('tick_time');
        });

        // Order queue (server → EA)
        Schema::create('aurum_mt5_orders_queue', function (Blueprint $table) {
            $table->id();
            $table->string('order_uuid', 50)->unique();
            $table->enum('action', ['OPEN_BUY', 'OPEN_SELL', 'CLOSE', 'MODIFY_SLTP']);
            $table->string('symbol', 20)->default('XAUUSDc');
            $table->decimal('lot_size', 8, 2);
            $table->decimal('sl_price', 10, 5)->nullable();
            $table->decimal('tp_price', 10, 5)->nullable();
            $table->bigInteger('mt5_ticket')->nullable();
            $table->integer('magic_number')->default(20260515);
            $table->string('comment', 100)->nullable();
            $table->enum('status', ['pending', 'sent', 'success', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->bigInteger('result_ticket')->nullable();
            $table->decimal('result_price', 10, 5)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            $table->index('status');
            $table->index('action');
        });

        // Account state
        Schema::create('aurum_mt5_account_state', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('account_login')->nullable();
            $table->string('broker', 100)->default('Exness');
            $table->string('server', 100)->nullable();
            $table->string('currency', 10)->default('USD');
            $table->decimal('balance', 12, 2);
            $table->decimal('equity', 12, 2);
            $table->decimal('margin', 12, 2);
            $table->decimal('free_margin', 12, 2);
            $table->decimal('floating_pnl', 12, 2)->default(0);
            $table->integer('open_positions_count')->default(0);
            $table->boolean('trade_allowed')->default(true);
            $table->timestamp('reported_at')->useCurrent();
        });

        // EA heartbeat
        Schema::create('aurum_mt5_heartbeats', function (Blueprint $table) {
            $table->id();
            $table->string('ea_version', 20)->nullable();
            $table->string('symbol', 20)->nullable();
            $table->integer('ping_ms')->nullable();
            $table->timestamp('heartbeat_at')->useCurrent();
            $table->index('heartbeat_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_mt5_heartbeats');
        Schema::dropIfExists('aurum_mt5_account_state');
        Schema::dropIfExists('aurum_mt5_orders_queue');
        Schema::dropIfExists('aurum_mt5_ticks');
    }
};
