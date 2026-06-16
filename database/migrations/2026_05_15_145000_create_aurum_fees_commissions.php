<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fees (10% profit, 2% loss)
        Schema::create('aurum_fees', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->enum('fee_type', ['profit_fee', 'loss_fee', 'platform_fee', 'withdrawal_fee']);
            $table->bigInteger('base_amount_usc');
            $table->decimal('fee_percent', 5, 2);
            $table->bigInteger('fee_amount_usc');
            $table->bigInteger('hwm_at_charge_usc')->nullable();
            $table->boolean('was_above_hwm')->default(false);
            $table->bigInteger('agent_commission_usc')->default(0);
            $table->bigInteger('admin_share_usc')->default(0);
            $table->enum('status', ['pending', 'collected', 'reversed'])->default('collected');
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('trade_id')->references('id')->on('aurum_trades')->onDelete('set null');
            $table->index('fee_type');
            $table->index('status');
            $table->index('created_at');
        });

        // Agent Commissions (40% of fees)
        Schema::create('aurum_commissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agent_user_id');
            $table->unsignedBigInteger('referred_user_id');
            $table->unsignedBigInteger('fee_id')->nullable();
            $table->bigInteger('base_fee_usc');
            $table->decimal('commission_percent', 5, 2)->default(40);
            $table->bigInteger('commission_usc');
            $table->enum('status', ['pending', 'available', 'paid_out', 'cancelled'])->default('available');
            $table->unsignedBigInteger('payout_id')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            
            $table->foreign('agent_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('referred_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('fee_id')->references('id')->on('aurum_fees')->onDelete('set null');
            $table->index('status');
            $table->index('agent_user_id');
        });

        // Agent Payouts (with TDS)
        Schema::create('aurum_agent_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agent_user_id');
            $table->bigInteger('gross_amount_usc');
            $table->bigInteger('tds_amount_usc');
            $table->decimal('tds_percent', 5, 2)->default(5);
            $table->bigInteger('net_amount_usc');
            $table->enum('method', ['upi', 'bank_transfer', 'usdt_trc20', 'usdt_bep20']);
            $table->string('destination', 200);
            $table->enum('status', ['pending', 'approved', 'processing', 'completed', 'rejected'])->default('pending');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('tx_reference', 200)->nullable();
            $table->timestamps();
            
            $table->foreign('agent_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
        });

        // HWM Records (track high water marks)
        Schema::create('aurum_hwm_records', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('previous_hwm_usc');
            $table->bigInteger('new_hwm_usc');
            $table->bigInteger('change_usc');
            $table->unsignedBigInteger('trade_id')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('trade_id')->references('id')->on('aurum_trades')->onDelete('set null');
            $table->index('aurum_user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_hwm_records');
        Schema::dropIfExists('aurum_agent_payouts');
        Schema::dropIfExists('aurum_commissions');
        Schema::dropIfExists('aurum_fees');
    }
};
