<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            // Phase 4: price ne actually kya kiya — A (signal-direction mein gaya)
            // ya B (opposite). NULL = abhi detect nahi hua / purana signal.
            $table->string('journey_direction', 10)->nullable()->after('first_move');
            // Kab pehli baar threshold-move hua (A/B decide hua) — tick time
            $table->timestamp('journey_direction_at')->nullable()->after('journey_direction');
            // Us waqt entry se kitna move (dollars) — diagnostics ke liye
            $table->decimal('journey_first_move_usd', 10, 2)->nullable()->after('journey_direction_at');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_signals', function (Blueprint $table) {
            $table->dropColumn(['journey_direction', 'journey_direction_at', 'journey_first_move_usd']);
        });
    }
};
