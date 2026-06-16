<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_suspicious_activity', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id')->nullable();
            $table->enum('activity_type', [
                'new_ip_login',
                'new_device',
                'failed_login_burst',
                'unusual_time_login',
                'large_wallet_change',
                'rapid_transactions',
                'withdrawal_without_trading',
                'trade_volume_spike',
                'rapid_trades',
                'multiple_p2p_cancels',
                'p2p_dispute_started',
                'admin_bulk_action',
                'settings_change',
                'kyc_resubmission',
                'other'
            ]);
            $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('low');
            $table->integer('risk_score')->default(0); // 0-100
            $table->string('title', 200);
            $table->text('description');
            $table->json('detection_data'); // What was detected
            $table->json('threshold_data')->nullable(); // What threshold breached
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->enum('status', ['detected', 'reviewed', 'false_positive', 'confirmed', 'auto_paused'])->default('detected');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->boolean('user_notified')->default(false);
            $table->timestamps();
            
            $table->index(['aurum_user_id', 'created_at']);
            $table->index(['severity', 'status']);
            $table->index('activity_type');
        });
        
        // User risk profiles · ongoing tracking
        Schema::create('aurum_user_risk_profile', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id')->unique();
            $table->integer('current_risk_score')->default(0); // 0-100
            $table->enum('risk_level', ['low', 'medium', 'high', 'critical'])->default('low');
            $table->integer('total_incidents')->default(0);
            $table->integer('confirmed_incidents')->default(0);
            $table->integer('false_positives')->default(0);
            $table->json('known_ips')->nullable();
            $table->json('known_devices')->nullable();
            $table->timestamp('last_incident_at')->nullable();
            $table->timestamp('last_assessed_at')->nullable();
            $table->boolean('is_paused')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_user_risk_profile');
        Schema::dropIfExists('aurum_suspicious_activity');
    }
};
