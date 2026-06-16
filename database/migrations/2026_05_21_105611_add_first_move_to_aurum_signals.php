<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->timestamp('mfe_at')->nullable()->after('sl_hit_at');
            $table->timestamp('mae_at')->nullable()->after('mfe_at');
            $table->string('first_move', 5)->nullable()->after('mae_at'); // 'tp' ya 'sl'
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropColumn(['mfe_at', 'mae_at', 'first_move']);
        });
    }
};