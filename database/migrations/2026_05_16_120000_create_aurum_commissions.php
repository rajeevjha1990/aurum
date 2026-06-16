<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_commission_rules', function (Blueprint $table) {
            $table->id();
            $table->string('rule_name', 100);
            $table->enum('source_type', ['trade_win', 'trade_loss', 'p2p_fee']);
            $table->decimal('agent_percent', 5, 2);
            $table->integer('min_amount_usc')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });
        
        Schema::create('aurum_commission_ledger', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agent_user_id');
            $table->unsignedBigInteger('referred_user_id');
            $table->enum('source_type', ['trade_win', 'trade_loss', 'p2p_fee']);
            $table->string('source_reference', 50)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->bigInteger('base_amount_usc');
            $table->decimal('commission_percent', 5, 2);
            $table->bigInteger('commission_usc');
            $table->enum('status', ['pending', 'credited', 'paid', 'cancelled'])->default('pending');
            $table->timestamp('credited_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('payout_id')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['agent_user_id', 'status']);
            $table->index(['referred_user_id', 'created_at']);
        });
        
        Schema::create('aurum_agent_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('agent_user_id');
            $table->bigInteger('total_commission_usc');
            $table->bigInteger('payout_amount_usc');
            $table->integer('commission_count');
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->enum('payout_method', ['wallet_credit', 'bank_transfer', 'usdt_transfer']);
            $table->unsignedBigInteger('bank_account_id')->nullable();
            $table->string('transaction_ref', 100)->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            
            $table->index(['agent_user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_agent_payouts');
        Schema::dropIfExists('aurum_commission_ledger');
        Schema::dropIfExists('aurum_commission_rules');
    }
};
