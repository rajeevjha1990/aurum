<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            // SL hit hone ke BAAD price wapas ENTRY level tak aaya kya? (what-if)
            // sirf sl_hit signals ke liye matlab — baki mein NULL
            $table->boolean('recovered_to_entry')->nullable()->after('recovered_to_tp');
            $table->timestamp('entry_recovery_at')->nullable()->after('recovered_to_entry');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropColumn(['recovered_to_entry', 'entry_recovery_at']);
        });
    }
};