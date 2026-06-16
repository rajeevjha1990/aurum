<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // P2P Offers (buy/sell listings)
        Schema::create('aurum_p2p_offers', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id'); // Maker
            $table->enum('type', ['buy', 'sell']); // buy = wants to buy USDT, sell = selling USDT
            $table->bigInteger('amount_usc'); // Total amount offered in USC
            $table->bigInteger('available_usc'); // Remaining after partial matches
            $table->bigInteger('min_trade_usc'); // Min amount per trade
            $table->bigInteger('max_trade_usc'); // Max amount per trade
            $table->decimal('price_per_usdt_inr', 10, 2); // INR per 1 USDT
            $table->enum('payment_methods', ['upi', 'bank_transfer', 'imps', 'neft', 'cash']);
            $table->string('payment_details', 500)->nullable(); // UPI ID / Account number etc
            $table->text('terms')->nullable(); // Maker's terms
            $table->enum('status', ['open', 'paused', 'completed', 'cancelled'])->default('open');
            $table->integer('time_limit_minutes')->default(15); // Payment timeout
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['type', 'status']);
            $table->index('aurum_user_id');
            $table->index('price_per_usdt_inr');
        });
        
        // P2P Trades (matched offers)
        Schema::create('aurum_p2p_trades', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('offer_id');
            $table->unsignedBigInteger('maker_user_id'); // Created offer
            $table->unsignedBigInteger('taker_user_id'); // Accepted offer
            $table->enum('trade_type', ['buy', 'sell']); // From taker's perspective
            $table->bigInteger('amount_usc'); // Amount of USDT
            $table->decimal('price_inr', 10, 2);
            $table->bigInteger('total_inr_paise'); // Total INR in paise
            $table->string('payment_method', 50);
            $table->string('payment_details', 500)->nullable();
            $table->enum('status', [
                'matched',        // Just matched · seller's USDT locked
                'awaiting_payment', // Buyer needs to pay INR
                'payment_marked', // Buyer claims paid
                'payment_confirmed', // Seller confirmed receipt
                'completed',      // USDT released to buyer
                'disputed',       // In dispute
                'cancelled',      // Cancelled before completion
                'expired',        // Timed out
            ])->default('matched');
            $table->string('payment_proof_url', 500)->nullable();
            $table->string('payment_utr', 100)->nullable(); // Bank UTR number
            $table->timestamp('payment_deadline')->nullable();
            $table->timestamp('matched_at')->nullable();
            $table->timestamp('payment_marked_at')->nullable();
            $table->timestamp('payment_confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 500)->nullable();
            $table->json('chat_history')->nullable(); // Messages between parties
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('status');
            $table->index('maker_user_id');
            $table->index('taker_user_id');
            $table->index('offer_id');
        });
        
        // P2P Disputes
        Schema::create('aurum_p2p_disputes', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('trade_id');
            $table->unsignedBigInteger('raised_by_user_id');
            $table->enum('reason', [
                'payment_not_received',
                'wrong_amount',
                'fake_proof',
                'partial_payment',
                'other',
            ]);
            $table->text('description');
            $table->json('evidence_urls')->nullable(); // Screenshots/files
            $table->enum('status', ['open', 'under_review', 'resolved_buyer', 'resolved_seller', 'closed'])->default('open');
            $table->text('admin_resolution')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            
            $table->index('status');
            $table->index('trade_id');
        });
        
        // P2P User Reputation
        Schema::create('aurum_p2p_reputation', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id')->unique();
            $table->integer('total_trades')->default(0);
            $table->integer('completed_trades')->default(0);
            $table->integer('cancelled_trades')->default(0);
            $table->integer('disputed_trades')->default(0);
            $table->integer('disputes_won')->default(0);
            $table->integer('disputes_lost')->default(0);
            $table->decimal('completion_rate', 5, 2)->default(0); // % completed
            $table->integer('avg_release_time_minutes')->default(0);
            $table->bigInteger('total_volume_usc')->default(0);
            $table->decimal('rating', 3, 2)->default(0); // 0-5 rating
            $table->integer('rating_count')->default(0);
            $table->boolean('is_verified_trader')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->timestamp('last_trade_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_p2p_reputation');
        Schema::dropIfExists('aurum_p2p_disputes');
        Schema::dropIfExists('aurum_p2p_trades');
        Schema::dropIfExists('aurum_p2p_offers');
    }
};
