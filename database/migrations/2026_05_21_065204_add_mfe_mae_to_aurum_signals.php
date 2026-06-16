<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->decimal('mfe_dollars', 10, 2)->nullable()->after('actual_pnl_usc');
            $table->decimal('mae_dollars', 10, 2)->nullable()->after('mfe_dollars');
            $table->timestamp('tp_hit_at')->nullable()->after('mae_dollars');
            $table->timestamp('sl_hit_at')->nullable()->after('tp_hit_at');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropColumn(['mfe_dollars', 'mae_dollars', 'tp_hit_at', 'sl_hit_at']);
        });
    }
};