<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE aurum_mt5_orders_queue MODIFY magic_number BIGINT(20)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE aurum_mt5_orders_queue MODIFY magic_number INT(11)');
    }
};
