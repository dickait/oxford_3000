<?php

namespace Tests\Feature;

use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToeflGenerateCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic skill
        ToeflSkill::create([
            'section' => 'structure',
            'cluster_id' => 1,
            'module_code' => 'MOD-1.2',
            'title' => 'Passive Voice Traps',
            'subtitle' => 'When inanimate objects require Be + V3',
            'formula' => 'Subject + Be + V3',
            'trap' => 'Inanimate subject with active verb',
            'triggers' => ['by', 'was discovered'],
            'description' => 'Passive voice mastery.',
            'sort_order' => 1,
        ]);
    }

    public function test_toefl_generate_command_executes_with_mock_provider(): void
    {
        $this->artisan('toefl:generate', [
            '--provider' => 'mock',
            '--count' => 3,
            '--batch-size' => 3,
            '--save' => 'db',
            '--no-interaction' => true,
        ])
            ->assertSuccessful();

        $this->assertDatabaseCount('toefl_questions', 3);

        $firstQuestion = ToeflQuestion::first();
        $this->assertNotNull($firstQuestion);
        $this->assertEquals('mock', $firstQuestion->ai_provider);
        $this->assertTrue($firstQuestion->is_ai_generated);
        $this->assertNotEmpty($firstQuestion->sentence);
        $this->assertNotEmpty($firstQuestion->options);
        $this->assertNotEmpty($firstQuestion->correct_answer);
    }
}
