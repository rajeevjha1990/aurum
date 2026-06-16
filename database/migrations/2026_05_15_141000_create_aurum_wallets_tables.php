<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // User Wallets
        Schema::create('aurum_wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('balance_usc')->default(0);
            $table->bigInteger('locked_usc')->default(0);
            $table->bigInteger('total_deposited_usc')->default(0);
            $table->bigInteger('total_withdrawn_usc')->default(0);
            $table->bigInteger('total_pnl_usc')->default(0);
            $table->bigInteger('total_fees_paid_usc')->default(0);
            $table->bigInteger('hwm_balance_usc')->default(0);
            $table->timestamp('last_transaction_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->unique('aurum_user_id');
        });

        // All Transactions (immutable ledger)
        Schema::create('aurum_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->enum('type', [
                'deposit', 'withdrawal', 'trade_pnl', 'fee_charge',
                'commission_earned', 'commission_payout', 'tax_deduction',
                'refund', 'adjustment', 'bonus'
            ]);
            $table->enum('direction', ['credit', 'debit']);
            $table->bigInteger('amount_usc');
            $table->bigInteger('balance_before_usc');
            $table->bigInteger('balance_after_usc');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->json('metadata')->nullable();
            $table->enum('status', ['pending', 'completed', 'failed', 'reversed'])->default('completed');
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('wallet_id')->references('id')->on('aurum_wallets')->onDelete('cascade');
            $table->index('type');
            $table->index('direction');
            $table->index(['reference_type', 'reference_id']);
            $table->index('status');
            $table->index('created_at');
        });

        // Balance Locks (for active positions)
        Schema::create('aurum_balance_locks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('wallet_id');
            $table->bigInteger('amount_usc');
            $table->string('lock_type', 50);
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->enum('status', ['active', 'released', 'expired'])->default('active');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('wallet_id')->references('id')->on('aurum_wallets')->onDelete('cascade');
            $table->index(['reference_type', 'reference_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_balance_locks');
        Schema::dropIfExists('aurum_transactions');
        Schema::dropIfExists('aurum_wallets');
    }
};
