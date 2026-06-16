<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Master Pool (single pool · admin-owned)
        Schema::create('aurum_master_pool', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('total_balance_usc')->default(0);
            $table->bigInteger('available_balance_usc')->default(0);
            $table->bigInteger('locked_balance_usc')->default(0);
            $table->bigInteger('hwm_balance_usc')->default(0);
            $table->decimal('current_drawdown_pct', 5, 2)->default(0);
            $table->decimal('peak_drawdown_pct', 5, 2)->default(0);
            $table->json('config')->nullable();
            $table->timestamps();
        });

        // Family Pools (max 5 users per pool)
        Schema::create('aurum_pools', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedBigInteger('owner_user_id');
            $table->enum('type', ['family', 'solo', 'partnership'])->default('family');
            $table->enum('status', ['active', 'paused', 'closed'])->default('active');
            $table->integer('max_users')->default(5);
            $table->integer('current_users')->default(0);
            $table->bigInteger('total_balance_usc')->default(0);
            $table->bigInteger('available_balance_usc')->default(0);
            $table->bigInteger('locked_balance_usc')->default(0);
            $table->bigInteger('hwm_balance_usc')->default(0);
            $table->decimal('current_drawdown_pct', 5, 2)->default(0);
            $table->json('config')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('owner_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->index('status');
            $table->index('owner_user_id');
        });

        // Pool members (multi-user mapping)
        Schema::create('aurum_pool_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pool_id');
            $table->unsignedBigInteger('aurum_user_id');
            $table->bigInteger('deposit_usc')->default(0);
            $table->bigInteger('current_balance_usc')->default(0);
            $table->bigInteger('total_pnl_usc')->default(0);
            $table->decimal('share_percent', 5, 2)->default(0);
            $table->enum('role', ['owner', 'member'])->default('member');
            $table->enum('status', ['active', 'paused', 'left'])->default('active');
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
            
            $table->foreign('pool_id')->references('id')->on('aurum_pools')->onDelete('cascade');
            $table->foreign('aurum_user_id')->references('id')->on('aurum_users')->onDelete('cascade');
            $table->unique(['pool_id', 'aurum_user_id']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_pool_members');
        Schema::dropIfExists('aurum_pools');
        Schema::dropIfExists('aurum_master_pool');
    }
};
