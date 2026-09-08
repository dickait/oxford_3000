<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('word_sense_id')->constrained('word_senses')->cascadeOnDelete();
            $table->date('studied_date');
            $table->string('session_type', 30)->default('learn');
            $table->timestamps();

            $table->unique(['user_id', 'word_sense_id', 'studied_date'], 'user_sense_date_unique');
            $table->index(['user_id', 'studied_date']);
        });

        // Backfill data dari user_word_progress yang sudah ada
        if (Schema::hasTable('user_word_progress')) {
            $existing = DB::table('user_word_progress')
                ->whereNotNull('last_reviewed_at')
                ->select('user_id', 'word_sense_id', DB::raw('DATE(last_reviewed_at) as studied_date'))
                ->distinct()
                ->get();

            foreach ($existing as $row) {
                if ($row->user_id && $row->word_sense_id && $row->studied_date) {
                    DB::table('study_logs')->insertOrIgnore([
                        'user_id' => $row->user_id,
                        'word_sense_id' => $row->word_sense_id,
                        'studied_date' => $row->studied_date,
                        'session_type' => 'learn',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('study_logs');
    }
};
