<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_tds_calculations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('withdrawal_id')->nullable();
            $table->bigInteger('base_amount_usc'); // Withdrawal amount
            $table->decimal('tds_percent', 5, 2)->default(5.00); // 5% default
            $table->bigInteger('tds_amount_usc'); // TDS deducted
            $table->bigInteger('net_amount_usc'); // After TDS
            $table->string('pan_number', 20)->nullable();
            $table->string('financial_year', 10); // e.g. 2025-26
            $table->string('quarter', 5); // e.g. Q1, Q2, Q3, Q4
            $table->enum('status', ['calculated', 'deducted', 'paid_to_govt', 'reversed'])->default('calculated');
            $table->date('deducted_at')->nullable();
            $table->date('paid_at')->nullable();
            $table->string('challan_number', 50)->nullable();
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index('aurum_user_id');
            $table->index('financial_year');
            $table->index('quarter');
            $table->index('status');
            $table->index(['financial_year', 'quarter']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_tds_calculations');
    }
};
