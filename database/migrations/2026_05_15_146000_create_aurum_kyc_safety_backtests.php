<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // KYC Submissions
        Schema::create('aurum_kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->enum('kyc_level', ['basic', 'full', 'enhanced'])->default('basic');
            $table->string('full_name', 200);
            $table->string('father_name', 200)->nullable();
            $table->date('date_of_birth');
            $table->string('pan_number', 20)->nullable();
            $table->string('aadhaar_number', 20)->nullable();
            $table->string('address_line1', 200);
            $table->string('address_line2', 200)->nullable();
            $table->string('city', 100);
            $table->string('state', 100);
            $table->string('pincode', 10);
            $table->string('country', 2)->default('IN');
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'requires_more_info'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_at')->useCurrent();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('reviewed_by')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
            $table->index('aurum_user_id');
        });

        // KYC Documents (uploaded files)
        Schema::create('aurum_kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('kyc_submission_id');
            $table->enum('document_type', ['pan', 'aadhaar_front', 'aadhaar_back', 'passport', 'bank_statement', 'utility_bill', 'selfie', 'other']);
            $table->string('file_path', 500);
            $table->string('file_name', 200);
            $table->integer('file_size_bytes');
            $table->string('mime_type', 50);
            $table->string('checksum', 64)->nullable();
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            
            $table->foreign('kyc_submission_id')->references('id')->on('aurum_kyc_submissions')->onDelete('cascade');
            $table->index('document_type');
        });

        // Drawdown Tracking (daily/weekly/monthly)
        Schema::create('aurum_drawdown_logs', function (Blueprint $table) {
            $table->id();
            $table->date('log_date');
            $table->enum('period', ['daily', 'weekly', 'monthly']);
            $table->bigInteger('starting_balance_usc');
            $table->bigInteger('lowest_balance_usc');
            $table->bigInteger('ending_balance_usc');
            $table->bigInteger('total_loss_usc')->default(0);
            $table->decimal('drawdown_percent', 5, 2);
            $table->boolean('limit_breached')->default(false);
            $table->decimal('limit_percent', 5, 2);
            $table->json('details')->nullable();
            $table->timestamps();
            
            $table->index('log_date');
            $table->index('period');
            $table->index('limit_breached');
            $table->unique(['log_date', 'period']);
        });

        // Backtest Runs
        Schema::create('aurum_backtests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('name', 200);
            $table->enum('strategy', ['ml_signals', 'pattern_only', 'manual_rules', 'fixed_levels']);
            $table->date('start_date');
            $table->date('end_date');
            $table->bigInteger('initial_balance_usc');
            $table->bigInteger('final_balance_usc')->nullable();
            $table->decimal('risk_per_trade_pct', 5, 2)->default(1);
            $table->json('parameters');
            $table->json('results')->nullable();
            $table->integer('total_trades')->nullable();
            $table->integer('wins')->nullable();
            $table->integer('losses')->nullable();
            $table->decimal('win_rate', 5, 2)->nullable();
            $table->decimal('profit_factor', 5, 2)->nullable();
            $table->decimal('max_drawdown_pct', 5, 2)->nullable();
            $table->decimal('sharpe_ratio', 5, 2)->nullable();
            $table->decimal('total_return_pct', 6, 2)->nullable();
            $table->enum('status', ['queued', 'running', 'completed', 'failed', 'cancelled'])->default('queued');
            $table->integer('progress_percent')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('status');
            $table->index('strategy');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_backtests');
        Schema::dropIfExists('aurum_drawdown_logs');
        Schema::dropIfExists('aurum_kyc_documents');
        Schema::dropIfExists('aurum_kyc_submissions');
    }
};
