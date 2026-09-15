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
        Schema::create('toefl_skills', function (Blueprint $table) {
            $table->id();
            $table->string('section', 32)->default('structure');
            $table->integer('cluster_id')->default(1);
            $table->string('module_code', 32)->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('formula')->nullable();
            $table->text('trap')->nullable();
            $table->json('triggers')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['section', 'cluster_id']);
        });

        Schema::create('toefl_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skill_id')->nullable()->constrained('toefl_skills')->nullOnDelete();
            $table->string('section', 32)->default('structure');
            $table->string('type', 32)->default('part_a'); // part_a, part_b
            $table->integer('cluster_id')->nullable();
            $table->string('module_code', 32)->nullable();
            $table->text('sentence');
            $table->json('options'); // [{id: 'A', text: '...'}, ...]
            $table->string('correct_answer', 4);
            $table->string('trap_type')->nullable();
            $table->text('explanation')->nullable();
            $table->boolean('is_ai_generated')->default(false);
            $table->string('ai_provider', 50)->nullable();
            $table->string('ai_model', 100)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['section', 'type']);
            $table->index(['module_code']);
            $table->index(['is_ai_generated']);
        });

        Schema::create('toefl_practice_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('section', 32)->default('structure');
            $table->string('session_type', 32)->default('standard'); // standard, ai_drill, custom
            $table->foreignId('skill_id')->nullable()->constrained('toefl_skills')->nullOnDelete();
            $table->integer('total_questions')->default(0);
            $table->integer('correct_count')->default(0);
            $table->decimal('accuracy_percentage', 5, 2)->default(0.00);
            $table->integer('toefl_scaled_score')->default(31);
            $table->integer('time_spent_seconds')->default(0);
            $table->string('ai_model_used', 100)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'section']);
            $table->index(['created_at']);
        });

        Schema::create('toefl_practice_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('toefl_practice_sessions')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('toefl_questions')->cascadeOnDelete();
            $table->string('user_answer', 4)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->integer('time_taken_seconds')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['session_id', 'is_correct']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('toefl_practice_answers');
        Schema::dropIfExists('toefl_practice_sessions');
        Schema::dropIfExists('toefl_questions');
        Schema::dropIfExists('toefl_skills');
    }
};
