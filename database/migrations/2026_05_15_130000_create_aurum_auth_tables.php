<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Aurum Users · Separate from marketing users
        Schema::create('aurum_users', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone', 20)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->enum('role', ['admin', 'user', 'agent', 'employee'])->default('user');
            $table->enum('status', ['pending', 'active', 'suspended', 'banned'])->default('pending');
            
            // 2FA
            $table->boolean('is_2fa_enabled')->default(false);
            $table->string('2fa_secret', 100)->nullable();
            $table->timestamp('2fa_enabled_at')->nullable();
            
            // Profile
            $table->string('avatar', 255)->nullable();
            $table->string('country', 2)->default('IN');
            $table->string('timezone', 50)->default('Asia/Kolkata');
            $table->string('language', 5)->default('en');
            
            // KYC
            $table->boolean('is_kyc_verified')->default(false);
            $table->timestamp('kyc_verified_at')->nullable();
            
            // Tracking
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->integer('login_count')->default(0);
            $table->integer('failed_login_count')->default(0);
            $table->timestamp('locked_until')->nullable();
            
            // Referral (for Phase 8 agent system)
            $table->string('referral_code', 20)->nullable()->unique();
            $table->unsignedBigInteger('referred_by')->nullable();
            
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('role');
            $table->index('status');
            $table->index('email');
            $table->index('referred_by');
        });

        // 2. 2FA Backup Codes
        Schema::create('aurum_2fa_backup_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('code_hash', 255);
            $table->boolean('is_used')->default(false);
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('aurum_user_id');
        });

        // 3. Login Attempts (audit trail)
        Schema::create('aurum_login_attempts', function (Blueprint $table) {
            $table->id();
            $table->string('email', 150);
            $table->string('ip_address', 45);
            $table->string('user_agent', 500)->nullable();
            $table->boolean('successful')->default(false);
            $table->string('failure_reason', 100)->nullable();
            $table->timestamp('attempted_at')->useCurrent();
            
            $table->index('email');
            $table->index('ip_address');
            $table->index('attempted_at');
        });

        // 4. User Devices (session tracking)
        Schema::create('aurum_user_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('device_id', 64)->unique();
            $table->string('device_name', 100)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('platform', 50)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('location', 100)->nullable();
            $table->timestamp('last_active_at')->useCurrent();
            $table->boolean('is_trusted')->default(false);
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('aurum_user_id');
            $table->index('device_id');
        });

        // 5. Password Resets
        Schema::create('aurum_password_resets', function (Blueprint $table) {
            $table->string('email', 150)->primary();
            $table->string('token', 255);
            $table->timestamp('created_at')->useCurrent();
            
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_password_resets');
        Schema::dropIfExists('aurum_user_devices');
        Schema::dropIfExists('aurum_login_attempts');
        Schema::dropIfExists('aurum_2fa_backup_codes');
        Schema::dropIfExists('aurum_users');
    }
};
