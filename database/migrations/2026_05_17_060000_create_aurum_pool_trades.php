<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pool trades · ONE entry per real MT5 trade
        Schema::create('aurum_pool_trades', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->enum('source_type', ['signal_auto', 'admin_manual'])->default('signal_auto');
            $table->unsignedBigInteger('signal_id')->nullable();
            $table->unsignedBigInteger('mt5_ticket')->nullable();
            $table->unsignedBigInteger('magic_number')->nullable();
            $table->string('symbol', 20)->default('XAUUSDc');
            $table->enum('direction', ['buy', 'sell']);
            $table->decimal('lot_size', 6, 2);
            $table->decimal('entry_price', 12, 5);
            $table->decimal('sl_price', 12, 5)->nullable();
            $table->decimal('tp_price', 12, 5)->nullable();
            $table->decimal('exit_price', 12, 5)->nullable();
            
            // Pool composition (snapshot at creation)
            $table->bigInteger('total_pool_capital_usc')->default(0);
            $table->integer('member_count')->default(0);
            $table->json('member_snapshot'); // [user_id, balance_at_time, share_percent, virtual_lot, margin_locked]
            
            // Outcome
            $table->bigInteger('total_pnl_usc')->nullable();
            $table->bigInteger('total_fees_usc')->nullable();
            $table->enum('status', ['pending_approval', 'approved', 'rejected', 'executing', 'open', 'closing', 'closed', 'failed', 'cancelled'])->default('pending_approval');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->text('rejection_reason')->nullable();
            
            // Exit tracking
            $table->integer('exit_requests_count')->default(0);
            
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            
            $table->index('status');
            $table->index('signal_id');
            $table->index('mt5_ticket');
        });
        
        // Add pool_trade_id to virtual trades
        if (!Schema::hasColumn('aurum_virtual_trades', 'pool_trade_id')) {
            Schema::table('aurum_virtual_trades', function (Blueprint $table) {
                $table->unsignedBigInteger('pool_trade_id')->nullable()->after('order_id');
                $table->index('pool_trade_id');
            });
        }
        
        // Exit requests · user wants out of pool trade
        Schema::create('aurum_pool_exit_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('virtual_trade_id');
            $table->unsignedBigInteger('pool_trade_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->text('reason')->nullable();
            $table->bigInteger('share_value_at_request_usc')->nullable(); // Current share value
            $table->bigInteger('floating_pnl_at_request_usc')->nullable();
            $table->enum('status', ['pending', 'approved_buyout', 'approved_close_all', 'denied'])->default('pending');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_response')->nullable();
            $table->bigInteger('final_payout_usc')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
            $table->index('virtual_trade_id');
            $table->index('pool_trade_id');
        });
        
        // Add exit_requested column to virtual_trades for quick lookup
        if (!Schema::hasColumn('aurum_virtual_trades', 'exit_requested')) {
            Schema::table('aurum_virtual_trades', function (Blueprint $table) {
                $table->boolean('exit_requested')->default(false)->after('pool_trade_id');
                $table->timestamp('exit_requested_at')->nullable()->after('exit_requested');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('aurum_virtual_trades', 'exit_requested')) {
            Schema::table('aurum_virtual_trades', function (Blueprint $table) {
                $table->dropColumn(['exit_requested', 'exit_requested_at']);
            });
        }
        if (Schema::hasColumn('aurum_virtual_trades', 'pool_trade_id')) {
            Schema::table('aurum_virtual_trades', function (Blueprint $table) {
                $table->dropColumn('pool_trade_id');
            });
        }
        Schema::dropIfExists('aurum_pool_exit_requests');
        Schema::dropIfExists('aurum_pool_trades');
    }
};
