<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Notifications (in-app)
        Schema::create('aurum_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('type', 100);
            $table->string('title', 200);
            $table->text('message');
            $table->json('data')->nullable();
            $table->string('icon', 50)->nullable();
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->string('action_url', 500)->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index(['aurum_user_id', 'is_read']);
            $table->index('type');
            $table->index('created_at');
        });

        // Emails sent log
        Schema::create('aurum_emails_sent', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id')->nullable();
            $table->string('to_email', 200);
            $table->string('from_email', 200);
            $table->string('subject', 500);
            $table->string('template', 100)->nullable();
            $table->json('variables')->nullable();
            $table->enum('status', ['queued', 'sent', 'delivered', 'opened', 'failed', 'bounced'])->default('queued');
            $table->text('error_message')->nullable();
            $table->string('message_id', 200)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
            $table->index('to_email');
        });

        // Support Tickets
        Schema::create('aurum_support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_id', 50)->unique();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('subject', 200);
            $table->enum('category', ['general', 'kyc', 'wallet', 'trading', 'technical', 'billing', 'complaint']);
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->text('description');
            $table->json('attachments')->nullable();
            $table->enum('status', ['open', 'in_progress', 'waiting_user', 'resolved', 'closed'])->default('open');
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('satisfaction_rating')->nullable();
            $table->text('satisfaction_comment')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('assigned_to')->references('id')->on('aurum_users')->onDelete('set null');
            $table->index('status');
            $table->index('category');
            $table->index('priority');
        });

        // Support Ticket Messages
        Schema::create('aurum_support_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->text('message');
            $table->json('attachments')->nullable();
            $table->boolean('is_internal_note')->default(false);
            $table->timestamps();
            
            $table->foreign('ticket_id')->references('id')->on('aurum_support_tickets')->onDelete('cascade');
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('ticket_id');
        });

        // Employee Tasks
        Schema::create('aurum_employee_tasks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('assigned_to');
            $table->unsignedBigInteger('created_by');
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->enum('type', ['kyc_review', 'support_response', 'compliance_check', 'investigation', 'follow_up', 'other']);
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', ['pending', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('completion_notes')->nullable();
            $table->timestamps();
            
            $table->foreign('assigned_to')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('status');
            $table->index('priority');
            $table->index(['reference_type', 'reference_id']);
        });

        // Telegram Links
        Schema::create('aurum_telegram_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->string('telegram_id', 50);
            $table->string('telegram_username', 100)->nullable();
            $table->string('verification_token', 100)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('notifications_enabled')->default(true);
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->unique('aurum_user_id');
            $table->unique('telegram_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_telegram_links');
        Schema::dropIfExists('aurum_employee_tasks');
        Schema::dropIfExists('aurum_support_messages');
        Schema::dropIfExists('aurum_support_tickets');
        Schema::dropIfExists('aurum_emails_sent');
        Schema::dropIfExists('aurum_notifications');
    }
};
