<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_backups', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 50)->unique();
            $table->enum('type', ['manual', 'auto', 'scheduled'])->default('manual');
            $table->enum('backup_type', ['database', 'files', 'full'])->default('database');
            $table->string('filename', 500);
            $table->string('filepath', 500);
            $table->bigInteger('size_bytes')->default(0);
            $table->enum('status', ['pending', 'in_progress', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->json('tables_included')->nullable();
            $table->integer('records_count')->default(0);
            $table->integer('duration_seconds')->default(0);
            $table->unsignedBigInteger('triggered_by')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            
            $table->index(['status', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_backups');
    }
};
