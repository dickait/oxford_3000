<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('word_senses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('word_id')->constrained('words')->cascadeOnDelete();
            $table->string('pos', 50);
            $table->string('cefr', 10)->index();
            $table->string('meaning_id', 255);
            $table->text('definition_id')->nullable();
            $table->text('example_en');
            $table->text('example_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('word_senses');
    }
};
