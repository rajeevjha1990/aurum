<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aurum_group_profile', function (Blueprint $table) {
            $table->decimal('confirm_zone', 8, 2)->nullable()->after('jeet_mfe_min');
            $table->decimal('exit_zone', 8, 2)->nullable()->after('confirm_zone');
        });
    }

    public function down(): void
    {
        Schema::table('aurum_group_profile', function (Blueprint $table) {
            $table->dropColumn(['confirm_zone', 'exit_zone']);
        });
    }
};
