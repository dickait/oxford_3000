<?php

namespace Tests\Feature;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminToeflQuestionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_user_cannot_access_admin_toefl_questions_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_USER,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('admin.toefl-questions.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_view_toefl_questions_distribution_per_mod(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
        ]);

        $skill1 = ToeflSkill::create([
            'section' => 'structure',
            'cluster_id' => 1,
            'module_code' => 'MOD-1.1',
            'title' => 'The 8 High-Yield TOEFL Tenses',
            'subtitle' => 'Past vs Present Perfect',
            'sort_order' => 1,
        ]);

        $skill2 = ToeflSkill::create([
            'section' => 'structure',
            'cluster_id' => 2,
            'module_code' => 'MOD-2.1',
            'title' => 'Missing Subject & Missing Verb Trap',
            'subtitle' => 'Sentence Core',
            'sort_order' => 2,
        ]);

        ToeflQuestion::create([
            'skill_id' => $skill1->id,
            'section' => 'structure',
            'type' => 'part_a',
            'cluster_id' => 1,
            'module_code' => 'MOD-1.1',
            'sentence' => 'She ____ in New York since 2015.',
            'options' => ['A' => 'lives', 'B' => 'lived', 'C' => 'has lived', 'D' => 'living'],
            'correct_answer' => 'C',
            'explanation' => 'Present perfect with since.',
            'is_ai_generated' => false,
        ]);

        ToeflQuestion::create([
            'skill_id' => $skill1->id,
            'section' => 'structure',
            'type' => 'part_b',
            'cluster_id' => 1,
            'module_code' => 'MOD-1.1',
            'sentence' => 'She [A] lived in New York [B] since 2015 [C] with her [D] family.',
            'options' => ['A' => 'lived', 'B' => 'since', 'C' => 'with her', 'D' => 'family'],
            'correct_answer' => 'A',
            'explanation' => 'Should be has lived.',
            'is_ai_generated' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.toefl-questions.index'));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ToeflQuestions/Index')
                ->where('summary.total_questions', 2)
                ->where('summary.total_part_a', 1)
                ->where('summary.total_part_b', 1)
                ->where('summary.total_clusters', 2)
                ->where('summary.total_subpoints', 2)
                ->where('summary.empty_subpoints', 1)
                ->where('clusters.0.code', 'MOD-1')
                ->where('clusters.0.total_questions', 2)
                ->where('clusters.0.modules.0.module_code', 'MOD-1.1')
                ->where('clusters.0.modules.0.part_a_count', 1)
                ->where('clusters.0.modules.0.part_b_count', 1)
                ->where('clusters.1.code', 'MOD-2')
                ->where('clusters.1.total_questions', 0)
            );
    }
}

