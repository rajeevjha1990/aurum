<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Active Aurum positions (live tracking)
        Schema::create('aurum_mt5_positions', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('mt5_ticket')->unique();
            $table->unsignedBigInteger('order_uuid_id')->nullable();
            $table->string('symbol', 20);
            $table->enum('direction', ['BUY', 'SELL']);
            $table->decimal('lot_size', 8, 2);
            $table->decimal('open_price', 10, 5);
            $table->decimal('current_price', 10, 5)->nullable();
            $table->decimal('sl_price', 10, 5)->nullable();
            $table->decimal('tp_price', 10, 5)->nullable();
            $table->integer('magic_number');
            $table->string('comment', 100)->nullable();
            $table->decimal('floating_pnl', 10, 2)->default(0);
            $table->decimal('floating_pnl_pips', 8, 2)->default(0);
            $table->decimal('swap', 10, 2)->default(0);
            $table->decimal('commission', 10, 2)->default(0);
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('opened_at');
            $table->timestamp('last_updated_at')->useCurrent();
            $table->timestamps();
            
            $table->index('status');
            $table->index('symbol');
            $table->index('direction');
        });

        // Closed Aurum trades (history with full P&L)
        Schema::create('aurum_mt5_closed_trades', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('mt5_ticket')->unique();
            $table->string('order_uuid', 50)->nullable();
            $table->string('symbol', 20);
            $table->enum('direction', ['BUY', 'SELL']);
            $table->decimal('lot_size', 8, 2);
            $table->decimal('open_price', 10, 5);
            $table->decimal('close_price', 10, 5);
            $table->decimal('sl_price', 10, 5)->nullable();
            $table->decimal('tp_price', 10, 5)->nullable();
            $table->integer('magic_number');
            $table->string('comment', 100)->nullable();
            $table->decimal('gross_pnl', 10, 2);
            $table->decimal('pnl_pips', 8, 2);
            $table->decimal('swap', 10, 2)->default(0);
            $table->decimal('commission', 10, 2)->default(0);
            $table->decimal('net_pnl', 10, 2);
            $table->enum('outcome', ['win', 'loss', 'breakeven']);
            $table->enum('close_reason', ['tp_hit', 'sl_hit', 'manual', 'admin_close', 'other']);
            $table->integer('duration_seconds');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at');
            $table->timestamps();
            
            $table->index('outcome');
            $table->index('close_reason');
            $table->index('closed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_mt5_closed_trades');
        Schema::dropIfExists('aurum_mt5_positions');
    }
};
