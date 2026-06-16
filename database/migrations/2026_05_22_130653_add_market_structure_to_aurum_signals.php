<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            // Market structure — sirf RECORD, signal generation nahi badalta
            $table->string('market_structure', 20)->nullable()->after('pattern_signature');
            $table->json('structure_detail')->nullable()->after('market_structure');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropColumn(['market_structure', 'structure_detail']);
        });
    }
};