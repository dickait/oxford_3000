<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_tower_inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('item_id')->constrained('tower_items')->onDelete('cascade');
            $table->unsignedInteger('quantity')->default(1);
            $table->boolean('is_equipped')->default(false);
            $table->unsignedTinyInteger('quick_slot')->nullable(); // 1, 2, or 3 for battle UI
            $table->timestamps();

            $table->index(['user_id', 'quick_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_tower_inventory');
    }
};
