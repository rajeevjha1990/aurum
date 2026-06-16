<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->string('setup_type', 20)->nullable()->after('timeframe');
            $table->index('setup_type');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropIndex(['setup_type']);
            $table->dropColumn('setup_type');
        });
    }
};
