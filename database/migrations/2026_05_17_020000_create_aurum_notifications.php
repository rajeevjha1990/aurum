<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->enum('category', [
                'trade',
                'kyc',
                'wallet',
                'p2p',
                'system',
                'security',
                'commission',
                'support',
                'announcement',
            ]);
            $table->enum('severity', ['info', 'success', 'warning', 'error'])->default('info');
            $table->string('icon', 10)->default('🔔');
            $table->string('title', 200);
            $table->text('message');
            $table->string('action_url', 500)->nullable();
            $table->string('action_label', 50)->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            $table->index(['aurum_user_id', 'is_read', 'created_at']);
            $table->index(['category', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_notifications');
    }
};
