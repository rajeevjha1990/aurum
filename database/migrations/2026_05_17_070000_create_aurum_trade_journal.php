<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aurum_trade_journal', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('aurum_user_id');
            $table->unsignedBigInteger('virtual_trade_id')->nullable();
            $table->enum('entry_type', ['pre_trade', 'post_trade', 'reflection', 'note'])->default('note');
            $table->string('title', 200);
            $table->text('content');
            $table->enum('mood', ['confident', 'cautious', 'fearful', 'greedy', 'neutral', 'frustrated', 'euphoric'])->default('neutral');
            $table->json('tags')->nullable(); // ['breakout', 'fomo', 'news-event', etc]
            $table->integer('rating')->nullable(); // 1-5 stars
            $table->boolean('is_pinned')->default(false);
            $table->timestamps();
            
            $table->index(['aurum_user_id', 'created_at']);
            $table->index('virtual_trade_id');
            $table->index('entry_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aurum_trade_journal');
    }
};
