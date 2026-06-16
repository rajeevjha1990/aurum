<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add pattern signature to signals
        if (!Schema::hasColumn('aurum_signals', 'pattern_signature')) {
            Schema::table('aurum_signals', function (Blueprint $table) {
                $table->string('pattern_signature', 100)->nullable()->index();
                $table->decimal('actual_exit_price', 10, 5)->nullable();
                $table->integer('actual_pnl_usc')->default(0);
                $table->enum('outcome', ['pending', 'tp_hit', 'sl_hit', 'expired_in_profit', 'expired_in_loss', 'breakeven'])->default('pending');
                $table->timestamp('outcome_at')->nullable();
            });
        }
        
        // Pattern stats aggregated
        if (!Schema::hasTable('aurum_signal_patterns')) {
            Schema::create('aurum_signal_patterns', function (Blueprint $table) {
                $table->id();
                $table->string('pattern_signature', 100)->unique();
                $table->string('direction', 10);
                $table->integer('total_occurrences')->default(0);
                $table->integer('wins')->default(0);
                $table->integer('losses')->default(0);
                $table->integer('breakeven')->default(0);
                $table->integer('best_pnl_usc')->default(0);
                $table->integer('worst_pnl_usc')->default(0);
                $table->decimal('total_pnl_usc', 12, 2)->default(0);
                $table->decimal('avg_pnl_usc', 10, 2)->default(0);
                $table->decimal('win_rate', 5, 2)->default(0);
                $table->json('sample_context')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_signal_patterns');
    }
};
