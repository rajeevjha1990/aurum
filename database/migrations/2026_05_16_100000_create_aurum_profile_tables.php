<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bank Accounts (for INR withdrawals)
        Schema::create('aurum_user_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('account_holder_name', 200);
            $table->string('bank_name', 200);
            $table->string('account_number', 50);
            $table->string('ifsc_code', 20);
            $table->string('branch_name', 200)->nullable();
            $table->string('account_type', 30)->default('savings'); // savings, current
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->text('verification_notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('aurum_user_id');
            $table->index('ifsc_code');
        });
        
        // Notification Preferences
        Schema::create('aurum_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id')->unique();
            
            // Email notifications
            $table->boolean('email_trade_executed')->default(true);
            $table->boolean('email_trade_closed')->default(true);
            $table->boolean('email_kyc_status')->default(true);
            $table->boolean('email_withdrawal_status')->default(true);
            $table->boolean('email_deposit_received')->default(true);
            $table->boolean('email_p2p_activity')->default(true);
            $table->boolean('email_login_alerts')->default(true);
            $table->boolean('email_margin_call')->default(true);
            $table->boolean('email_marketing')->default(false);
            
            // SMS notifications
            $table->boolean('sms_trade_executed')->default(false);
            $table->boolean('sms_margin_call')->default(true);
            $table->boolean('sms_login_alerts')->default(false);
            $table->boolean('sms_otp')->default(true);
            
            // Telegram notifications
            $table->string('telegram_chat_id', 50)->nullable();
            $table->boolean('telegram_enabled')->default(false);
            $table->boolean('telegram_all_trades')->default(true);
            $table->boolean('telegram_signals')->default(true);
            $table->boolean('telegram_margin_call')->default(true);
            
            $table->timestamps();
        });
        
        // Profile audit (changes tracked)
        Schema::create('aurum_profile_changes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('field_name', 100);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('changed_at');
            
            $table->index(['aurum_user_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_profile_changes');
        Schema::dropIfExists('aurum_notification_preferences');
        Schema::dropIfExists('aurum_user_bank_accounts');
    }
};
