<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // System metric snapshots (per-minute aggregates)
        Schema::create('aurum_system_metrics', function (Blueprint $table) {
            $table->id();
            $table->timestamp('captured_at')->useCurrent();
            
            // User metrics
            $table->integer('active_users_5min')->default(0);
            $table->integer('total_users')->default(0);
            $table->integer('logged_in_now')->default(0);
            
            // Trading metrics
            $table->integer('open_trades')->default(0);
            $table->integer('pending_orders')->default(0);
            $table->integer('trades_last_hour')->default(0);
            $table->bigInteger('floating_pnl_total_usc')->default(0);
            $table->bigInteger('volume_last_hour_usc')->default(0);
            
            // P2P metrics
            $table->integer('active_p2p_offers')->default(0);
            $table->integer('p2p_in_escrow')->default(0);
            $table->integer('p2p_completed_today')->default(0);
            
            // Wallet metrics
            $table->bigInteger('total_balance_usc')->default(0);
            $table->bigInteger('total_locked_usc')->default(0);
            
            // System metrics
            $table->integer('tick_rate_per_min')->default(0);
            $table->decimal('avg_api_response_ms', 8, 2)->default(0);
            $table->integer('error_count_5min')->default(0);
            $table->integer('db_query_count_5min')->default(0);
            
            $table->index('captured_at');
        });
        
        // API request logs
        Schema::create('aurum_api_logs', function (Blueprint $table) {
            $table->id();
            $table->string('method', 10);
            $table->string('endpoint', 255);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->integer('status_code')->nullable();
            $table->integer('response_time_ms')->nullable();
            $table->integer('db_query_count')->nullable();
            $table->bigInteger('memory_used_kb')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->useCurrent();
            
            $table->index('created_at');
            $table->index(['status_code', 'created_at']);
            $table->index('endpoint');
        });
        
        // System alerts (threshold breaches)
        Schema::create('aurum_system_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('alert_type', 50);
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->string('title', 200);
            $table->text('message')->nullable();
            $table->decimal('metric_value', 15, 2)->nullable();
            $table->decimal('threshold_value', 15, 2)->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamp('resolved_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            
            $table->index(['alert_type', 'is_resolved']);
            $table->index('severity');
        });
        
        // Endpoint performance (aggregated per hour)
        Schema::create('aurum_endpoint_stats', function (Blueprint $table) {
            $table->id();
            $table->string('endpoint', 255);
            $table->string('method', 10);
            $table->date('stat_date');
            $table->integer('stat_hour'); // 0-23
            $table->integer('request_count')->default(0);
            $table->integer('error_count')->default(0);
            $table->decimal('avg_response_ms', 8, 2)->default(0);
            $table->integer('max_response_ms')->default(0);
            $table->integer('min_response_ms')->default(0);
            $table->timestamps();
            
            $table->unique(['endpoint', 'method', 'stat_date', 'stat_hour'], 'endpoint_stats_unique');
            $table->index(['stat_date', 'stat_hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_endpoint_stats');
        Schema::dropIfExists('aurum_system_alerts');
        Schema::dropIfExists('aurum_api_logs');
        Schema::dropIfExists('aurum_system_metrics');
    }
};
