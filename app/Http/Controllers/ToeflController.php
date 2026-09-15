<?php

namespace App\Http\Controllers;

use App\Models\ToeflSkill;
use App\Services\ToeflAiDrillService;
use App\Services\ToeflPracticeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class ToeflController extends Controller
{
    public function __construct(
        protected ToeflPracticeService $practiceService,
        protected ToeflAiDrillService $aiDrillService
    ) {}

    /**
     * Redirect general theory endpoint to default section (Structure & Written Expression).
     */
    public function theory(): RedirectResponse
    {
        return redirect()->route('toefl.theory.structure');
    }

    /**
     * Display the TOEFL Structure & Written Expression Theory Codex.
     */
    public function theoryStructure(Request $request): Response
    {
        $dataPath = base_path('data/toefl_theory_structure.json');
        $theoryData = [];

        if (File::exists($dataPath)) {
            $jsonContent = File::get($dataPath);
            $theoryData = json_decode($jsonContent, true) ?: [];
        }

        return Inertia::render('Toefl/Theory', [
            'activeSection' => 'structure',
            'theory' => $theoryData,
        ]);
    }

    /**
     * Redirect general practice endpoint to default section (Structure & Written Expression).
     */
    public function practice(): RedirectResponse
    {
        return redirect()->route('toefl.practice.structure');
    }

    /**
     * Display the TOEFL Structure & Written Expression Practice Dashboard.
     */
    public function practiceStructure(Request $request): Response
    {
        $user = $request->user();
        $stats = $this->practiceService->getDashboardStats($user, 'structure');

        $skills = ToeflSkill::where('section', 'structure')
            ->orderBy('sort_order', 'asc')
            ->get(['id', 'cluster_id', 'module_code', 'title', 'subtitle', 'formula', 'trap']);

        return Inertia::render('Toefl/Structure/Dashboard', [
            'activeSection' => 'structure',
            'stats' => $stats,
            'skills' => $skills,
        ]);
    }

    /**
     * Display the Active Practice / Exam Page.
     */
    public function practiceStructurePlay(Request $request): Response
    {
        $skillId = $request->query('skill_id') ? (int) $request->query('skill_id') : null;
        $moduleCode = $request->query('module');
        if (!$skillId && $moduleCode) {
            $skill = ToeflSkill::where('section', 'structure')->where('module_code', $moduleCode)->first();
            if ($skill) {
                $skillId = $skill->id;
            }
        }

        $type = $request->query('type');
        $count = min(max((int) $request->query('count', 15), 3), 40);

        $skills = ToeflSkill::where('section', 'structure')
            ->orderBy('sort_order', 'asc')
            ->get(['id', 'cluster_id', 'module_code', 'title', 'subtitle', 'formula', 'trap']);

        $initialQuestions = $this->practiceService->getQuestions('structure', $skillId, $type, $count);

        return Inertia::render('Toefl/Structure/Play', [
            'activeSection' => 'structure',
            'skills' => $skills,
            'initialQuestions' => $initialQuestions,
            'selectedSkillId' => $skillId,
        ]);
    }

    /**
     * Display the Practice Session History Page.
     */
    public function practiceStructureHistory(Request $request): Response
    {
        $user = $request->user();
        $stats = $this->practiceService->getDashboardStats($user, 'structure');

        $sessions = \App\Models\ToeflPracticeSession::with('skill')
            ->where('user_id', $user->id)
            ->where('section', 'structure')
            ->whereNotNull('completed_at')
            ->orderBy('completed_at', 'desc')
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'session_type' => $s->session_type,
                    'skill_title' => $s->skill?->title,
                    'total_questions' => $s->total_questions,
                    'correct_count' => $s->correct_count,
                    'accuracy_percentage' => (float) $s->accuracy_percentage,
                    'toefl_scaled_score' => $s->toefl_scaled_score,
                    'time_spent_seconds' => $s->time_spent_seconds,
                    'ai_model_used' => $s->ai_model_used,
                    'completed_at' => $s->completed_at?->format('d M Y, H:i'),
                ];
            });

        return Inertia::render('Toefl/Structure/History', [
            'activeSection' => 'structure',
            'sessions' => $sessions,
            'totalSessionsCount' => $stats['total_sessions'] ?? 0,
            'overallAccuracy' => $stats['overall_accuracy'] ?? 0,
            'estimatedScaledScore' => $stats['estimated_scaled_score'] ?? 31,
        ]);
    }

    /**
     * API: Get practice questions with optional skill and part filter.
     */
    public function getQuestions(Request $request): JsonResponse
    {
        $skillId = $request->query('skill_id') ? (int) $request->query('skill_id') : null;
        $moduleCode = $request->query('module');
        if (!$skillId && $moduleCode) {
            $skill = ToeflSkill::where('section', 'structure')->where('module_code', $moduleCode)->first();
            if ($skill) {
                $skillId = $skill->id;
            }
        }
        $type = $request->query('type');
        $limit = min(max((int) $request->query('limit', 15), 3), 40);

        $questions = $this->practiceService->getQuestions('structure', $skillId, $type, $limit);

        return response()->json([
            'status' => 'success',
            'questions' => $questions,
            'count' => count($questions),
        ]);
    }

    /**
     * API: Submit user practice session answers.
     */
    public function submitPractice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'section' => 'string|in:structure,listening,reading',
            'session_type' => 'string|in:standard,ai_drill,custom',
            'skill_id' => 'nullable|integer',
            'time_spent_seconds' => 'integer|min:0',
            'ai_model_used' => 'nullable|string|max:100',
            'answers' => 'required|array|min:1',
            'answers.*.question_id' => 'required|integer',
            'answers.*.answer' => 'nullable|string|max:4',
            'answers.*.time_taken' => 'nullable|integer|min:0',
        ]);

        $result = $this->practiceService->submitSession($request->user(), $validated);

        // Fetch updated stats to send back for instant reactive dashboard sync
        $updatedStats = $this->practiceService->getDashboardStats($request->user(), 'structure');

        return response()->json([
            'status' => 'success',
            'result' => $result,
            'stats' => $updatedStats,
        ]);
    }

    /**
     * API: Get specific session review details.
     */
    public function getSessionReview(Request $request, int $id): JsonResponse
    {
        $review = $this->practiceService->getSessionReview($request->user(), $id);

        if (!$review) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi latihan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'review' => $review,
        ]);
    }

    /**
     * API: Discover locally available Ollama models.
     */
    public function getOllamaModels(Request $request): JsonResponse
    {
        $host = $request->query('host', 'http://localhost:11434');
        $result = $this->aiDrillService->discoverOllamaModels($host);

        return response()->json($result);
    }

    /**
     * API: Generate AI drill questions via Ollama.
     */
    public function generateAiDrill(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider' => 'string|in:ollama,gemini,openai',
            'host' => 'nullable|string|url',
            'model' => 'required|string|max:100',
            'skill_id' => 'nullable|integer',
            'count' => 'integer|min:1|max:15',
        ]);

        try {
            $questions = $this->aiDrillService->generateQuestions($validated, $request->user());

            return response()->json([
                'status' => 'success',
                'questions' => $questions,
                'count' => count($questions),
                'model' => $validated['model'],
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
