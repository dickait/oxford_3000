<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dungeon_floors', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('floor_number')->unique(); // 0 = Safe Hub Town
            $table->string('name');
            $table->string('recommended_cefr', 10)->default('A1'); // A1, A2, B1, B2, C1
            $table->unsignedInteger('total_camps')->default(4);
            $table->json('camps_config')->nullable(); // Config for camps: monster types, hp, drops
            $table->string('boss_name')->nullable();
            $table->unsignedInteger('boss_hp')->nullable();
            $table->unsignedInteger('boss_atk')->nullable();
            $table->unsignedInteger('boss_attack_interval_sec')->default(5);
            $table->string('boss_sprite')->nullable();
            $table->unsignedInteger('reward_xp')->default(50);
            $table->unsignedInteger('reward_coins')->default(25);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dungeon_floors');
    }
};
