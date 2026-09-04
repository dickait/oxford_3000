<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('xp')->default(0);
            $table->unsignedInteger('level')->default(1);
            $table->unsignedInteger('streak_count')->default(0);
            $table->unsignedInteger('best_streak')->default(0);
            $table->date('last_study_date')->nullable();
            $table->unsignedInteger('streak_freeze_count')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'xp',
                'level',
                'streak_count',
                'best_streak',
                'last_study_date',
                'streak_freeze_count',
            ]);
        });
    }
};
