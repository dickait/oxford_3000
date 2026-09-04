<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_word_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('word_sense_id')->constrained('word_senses')->cascadeOnDelete();
            $table->unsignedTinyInteger('box_level')->default(1);
            $table->unsignedSmallInteger('interval_days')->default(1);
            $table->timestamp('next_review_at')->useCurrent();
            $table->timestamp('last_reviewed_at')->nullable();
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('mistake_count')->default(0);
            $table->unsignedInteger('correct_streak')->default(0);
            $table->string('status', 20)->default('learning'); // 'learning', 'weak', 'mastered'
            $table->timestamps();

            $table->unique(['user_id', 'word_sense_id']);
            $table->index(['user_id', 'next_review_at']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_word_progress');
    }
};
