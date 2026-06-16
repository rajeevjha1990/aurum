<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tickets
        Schema::create('aurum_support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique(); // TKT-XXXXX
            $table->unsignedBigInteger('aurum_user_id'); // User who created
            $table->string('subject', 300);
            $table->enum('category', [
                'kyc',
                'wallet',
                'trade',
                'p2p',
                'deposit',
                'withdrawal',
                'technical',
                'account',
                'compliance',
                'other',
            ])->default('other');
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', [
                'open',           // Just created
                'in_progress',    // Admin working on it
                'awaiting_user',  // Need user response
                'resolved',       // Resolved by admin
                'closed',         // Closed by user or auto
            ])->default('open');
            $table->unsignedBigInteger('assigned_to')->nullable(); // Admin user ID
            $table->unsignedBigInteger('related_id')->nullable(); // Related trade/order/etc
            $table->string('related_type', 50)->nullable(); // virtual_trade, p2p_trade, etc
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('user_message_count')->default(0);
            $table->integer('admin_message_count')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'priority']);
            $table->index('aurum_user_id');
            $table->index('assigned_to');
        });
        
        // Messages (back-and-forth)
        Schema::create('aurum_support_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('sender_user_id'); // User or admin
            $table->enum('sender_role', ['user', 'admin', 'system'])->default('user');
            $table->text('message');
            $table->json('attachments')->nullable(); // URLs/paths
            $table->boolean('is_internal_note')->default(false); // Admin-only note
            $table->boolean('is_read_by_user')->default(false);
            $table->boolean('is_read_by_admin')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            $table->index(['ticket_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_support_messages');
        Schema::dropIfExists('aurum_support_tickets');
    }
};
