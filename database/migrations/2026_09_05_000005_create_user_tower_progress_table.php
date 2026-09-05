<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_tower_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->onDelete('cascade');
            $table->unsignedInteger('current_floor')->default(0); // 0 = Safe Hub
            $table->unsignedInteger('max_unlocked_floor')->default(0);
            $table->integer('player_current_hp')->default(100);
            $table->unsignedInteger('base_max_hp')->default(100);
            $table->integer('stat_atk_bonus')->default(0);
            $table->integer('stat_def_bonus')->default(0);
            $table->json('active_buffs')->nullable(); // e.g. {"atk_multiplier": 1.3, "source": "campfire"}
            $table->json('failed_words_cache')->nullable(); // Array of word IDs for Defeat Recap
            $table->json('cleared_camps')->nullable(); // Array of cleared camp IDs in current floor
            $table->boolean('has_boss_key')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_tower_progress');
    }
};
