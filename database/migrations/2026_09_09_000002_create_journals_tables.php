<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('entry_date')->index();
            $table->string('title', 255);
            $table->text('content');
            $table->string('mood', 30)->nullable();
            $table->unsignedInteger('xp_earned')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'entry_date']);
        });

        Schema::create('journal_sentences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_id')->constrained('journals')->cascadeOnDelete();
            $table->foreignId('word_id')->nullable()->constrained('words')->nullOnDelete();
            $table->string('target_word', 100);
            $table->text('sentence');
            $table->text('translation')->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['journal_id', 'target_word']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journal_sentences');
        Schema::dropIfExists('journals');
    }
};
