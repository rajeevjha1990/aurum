<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->unsignedBigInteger('actor_user_id')->nullable(); // Who did it
            $table->string('actor_role', 50)->nullable(); // admin, agent, user
            $table->string('actor_name', 100)->nullable();
            $table->string('actor_email', 150)->nullable();
            $table->string('action', 100); // e.g. "kyc.approve"
            $table->string('action_category', 50); // kyc, wallet, trade, p2p, settings
            $table->string('target_type', 50)->nullable(); // user, kyc_submission, trade
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name', 200)->nullable(); // Human-readable target
            $table->json('old_values')->nullable(); // Before state
            $table->json('new_values')->nullable(); // After state
            $table->text('description')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('http_method', 10)->nullable();
            $table->string('http_url', 500)->nullable();
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index(['actor_user_id', 'created_at']);
            $table->index(['action_category', 'created_at']);
            $table->index(['target_type', 'target_id']);
            $table->index('severity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_audit_logs');
    }
};
