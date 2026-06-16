<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Deposits
        Schema::create('aurum_deposits', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('amount_usc');
            $table->decimal('amount_inr', 12, 2)->nullable();
            $table->enum('method', ['upi', 'bank_transfer', 'usdt_trc20', 'usdt_bep20', 'crypto_other', 'p2p']);
            $table->string('payment_id', 100)->nullable();
            $table->string('tx_hash', 200)->nullable();
            $table->string('from_address', 200)->nullable();
            $table->json('payment_details')->nullable();
            $table->enum('status', ['pending', 'verifying', 'confirmed', 'rejected', 'expired'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('verified_by')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
            $table->index('method');
            $table->index('created_at');
        });

        // Withdrawals
        Schema::create('aurum_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('amount_usc');
            $table->bigInteger('net_amount_usc');
            $table->bigInteger('tds_amount_usc')->default(0);
            $table->decimal('amount_inr', 12, 2)->nullable();
            $table->enum('method', ['upi', 'bank_transfer', 'usdt_trc20', 'usdt_bep20']);
            $table->string('destination', 200);
            $table->json('payment_details')->nullable();
            $table->enum('status', ['pending', 'approved', 'processing', 'completed', 'rejected', 'cancelled'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->string('tx_hash', 200)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('approved_by')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
            $table->index('method');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_withdrawals');
        Schema::dropIfExists('aurum_deposits');
    }
};
