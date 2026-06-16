<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('aurum_user_trade_orders', 'metadata')) {
            Schema::table('aurum_user_trade_orders', function (Blueprint $table) {
                $table->json('metadata')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('aurum_user_trade_orders', 'metadata')) {
            Schema::table('aurum_user_trade_orders', function (Blueprint $table) {
                $table->dropColumn('metadata');
            });
        }
    }
};
