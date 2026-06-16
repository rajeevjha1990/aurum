<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_requests', function (Blueprint $table) {
            $table->id();
            
            // Form data
            $table->string('name', 100);
            $table->string('email', 150);
            $table->text('message')->nullable();
            
            // Tracking
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('utm_source', 50)->nullable();
            $table->string('utm_medium', 50)->nullable();
            $table->string('utm_campaign', 100)->nullable();
            
            // Admin workflow
            $table->enum('status', ['pending', 'approved', 'rejected', 'invited'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
            $table->index('email');
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
