<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tower_items', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->enum('type', ['consumable', 'equipment', 'key']);
            $table->text('description')->nullable();
            $table->unsignedInteger('price_coins')->default(0);
            $table->string('effect_type')->nullable(); // heal, freeze, reveal, buff_atk, buff_def
            $table->integer('effect_value')->default(0);
            $table->string('icon_asset')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tower_items');
    }
};
