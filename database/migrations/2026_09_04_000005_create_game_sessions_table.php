<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('game_type', 50); // e.g. 'translate_blitz'
            $table->integer('score')->default(0);
            $table->unsignedInteger('correct_count')->default(0);
            $table->unsignedInteger('total_questions')->default(0);
            $table->decimal('accuracy', 5, 2)->default(0.00);
            $table->unsignedInteger('max_combo')->default(0);
            $table->unsignedInteger('duration_seconds')->default(60);
            $table->unsignedInteger('xp_earned')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'game_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_sessions');
    }
};
