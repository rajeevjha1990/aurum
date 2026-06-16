<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_pattern_strategy', function (Blueprint $table) {
            $table->id();

            // Link key — aurum_signal_patterns / aurum_group_profile se jodta hai.
            // Stats yahan NAHI rakhe — woh tables source of truth hain (no duplication).
            $table->string('pattern_signature')->unique();

            // Decision layer
            $table->enum('tier', ['king', 'strong', 'marginal', 'observe', 'death'])->default('observe');
            $table->enum('status', ['active', 'cooling_off', 'banned', 'new'])->default('new');

            // Filter config (Phase 3)
            $table->decimal('gate_1_threshold', 5, 2)->default(55.00);
            $table->decimal('gate_2_threshold', 5, 2)->default(50.00);
            $table->integer('gate_2_lookback')->default(7);
            $table->integer('min_sample_size')->default(5);

            // Journey A brain config (Phase 5)
            $table->decimal('journey_a_min_mfe', 10, 2)->nullable();
            $table->decimal('journey_a_max_mfe', 10, 2)->nullable();
            $table->decimal('journey_a_reversal_pct', 5, 2)->default(50.00);

            // Journey B brain config (Phase 6)
            $table->decimal('journey_b_min_mae', 10, 2)->nullable();
            $table->decimal('journey_b_max_mae', 10, 2)->nullable();
            $table->decimal('journey_b_recovery_rate', 5, 2)->nullable();
            $table->decimal('journey_b_opposite_trigger_mae', 10, 2)->nullable();
            $table->decimal('journey_b_opposite_target', 10, 2)->nullable();

            // Meta — koi stats nahi, sirf evaluation tracking + notes
            $table->timestamp('last_evaluation_time')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_pattern_strategy');
    }
};
