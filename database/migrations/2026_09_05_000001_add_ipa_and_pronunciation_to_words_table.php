<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->string('ipa', 100)->nullable()->after('clarification');
            $table->string('pronunciation_id', 150)->nullable()->after('ipa');
        });
    }

    public function down(): void
    {
        Schema::table('words', function (Blueprint $table) {
            $table->dropColumn(['ipa', 'pronunciation_id']);
        });
    }
};
