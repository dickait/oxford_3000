<?php

namespace App\Services;

use App\Models\ToeflPracticeAnswer;
use App\Models\ToeflPracticeSession;
use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ToeflPracticeService
{
    /**
     * Get aggregated dashboard statistics and skill mastery for a user.
     */
    public function getDashboardStats(User $user, string $section = 'structure'): array
    {
        $completedSessions = ToeflPracticeSession::where('user_id', $user->id)
            ->where('section', $section)
            ->whereNotNull('completed_at')
            ->orderBy('completed_at', 'desc')
            ->get();

        $totalSessions = $completedSessions->count();
        $totalQuestions = $completedSessions->sum('total_questions');
        $totalCorrect = $completedSessions->sum('correct_count');
        $totalTimeSeconds = $completedSessions->sum('time_spent_seconds');

        $overallAccuracy = $totalQuestions > 0 ? round(($totalCorrect / $totalQuestions) * 100, 1) : 0.0;
        $estimatedScaledScore = ToeflPracticeSession::calculateScaledScore($totalCorrect, $totalQuestions);

        // Score trajectory (last 10 sessions)
        $scoreHistory = $completedSessions->take(10)->reverse()->values()->map(function ($s) {
            return [
                'id' => $s->id,
                'date' => $s->completed_at?->format('d M H:i'),
                'session_type' => $s->session_type,
                'accuracy' => (float) $s->accuracy_percentage,
                'scaled_score' => $s->toefl_scaled_score,
                'correct_count' => $s->correct_count,
                'total_questions' => $s->total_questions,
            ];
        });

        // 12-Skill Mastery Analysis
        $skills = ToeflSkill::where('section', $section)
            ->orderBy('sort_order', 'asc')
            ->get();

        // Get all answers from user for this section
        $userAnswers = DB::table('toefl_practice_answers')
            ->join('toefl_practice_sessions', 'toefl_practice_answers.session_id', '=', 'toefl_practice_sessions.id')
            ->join('toefl_questions', 'toefl_practice_answers.question_id', '=', 'toefl_questions.id')
            ->where('toefl_practice_sessions.user_id', $user->id)
            ->where('toefl_practice_sessions.section', $section)
            ->select(
                'toefl_questions.skill_id',
                'toefl_questions.module_code',
                DB::raw('COUNT(*) as total_attempts'),
                DB::raw('SUM(CASE WHEN toefl_practice_answers.is_correct THEN 1 ELSE 0 END) as correct_attempts')
            )
            ->groupBy('toefl_questions.skill_id', 'toefl_questions.module_code')
            ->get()
            ->keyBy(function ($item) {
                return $item->skill_id ?: $item->module_code;
            });

        $skillMastery = $skills->map(function ($skill) use ($userAnswers) {
            $stats = $userAnswers->get($skill->id) ?? $userAnswers->get($skill->module_code);
            $totalAttempts = $stats ? (int) $stats->total_attempts : 0;
            $correctAttempts = $stats ? (int) $stats->correct_attempts : 0;
            $accuracy = $totalAttempts > 0 ? round(($correctAttempts / $totalAttempts) * 100, 1) : 0;

            $status = 'untested';
            if ($totalAttempts > 0) {
                if ($accuracy >= 80) {
                    $status = 'mastered';
                } elseif ($accuracy >= 60) {
                    $status = 'learning';
                } else {
                    $status = 'needs_practice';
                }
            }

            return [
                'id' => $skill->id,
                'cluster_id' => $skill->cluster_id,
                'module_code' => $skill->module_code,
                'title' => $skill->title,
                'subtitle' => $skill->subtitle,
                'formula' => $skill->formula,
                'total_attempts' => $totalAttempts,
                'correct_attempts' => $correctAttempts,
                'accuracy' => $accuracy,
                'status' => $status,
            ];
        });

        // Recent 5 sessions
        $recentSessions = $completedSessions->take(5)->values()->map(function ($s) {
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

        return [
            'total_sessions' => $totalSessions,
            'total_questions' => $totalQuestions,
            'total_correct' => $totalCorrect,
            'overall_accuracy' => $overallAccuracy,
            'estimated_scaled_score' => $estimatedScaledScore,
            'total_time_seconds' => $totalTimeSeconds,
            'skill_mastery' => $skillMastery,
            'score_history' => $scoreHistory,
            'recent_sessions' => $recentSessions,
        ];
    }

    /**
     * Get practice questions based on mode, skill, or part filter.
     * When type is null/'all', enforces the official TOEFL Section 2 sequential distribution:
     * Part A (Sentence Completion) is served first, followed by Part B (Written Expression),
     * matching the official 15:25 (37.5% : 62.5%) ratio scaled to $limit.
     */
    public function getQuestions(string $section = 'structure', ?int $skillId = null, ?string $type = null, int $limit = 15): array
    {
        $limit = max(1, $limit);

        // Kasus 1: Pengguna secara spesifik memilih hanya 'part_a' atau hanya 'part_b'
        if ($type && in_array($type, ['part_a', 'part_b'])) {
            $query = ToeflQuestion::with('skill')->where('section', $section)->where('type', $type);

            if ($skillId) {
                $query->where('skill_id', $skillId);
            }

            $questions = $query->inRandomOrder()->take($limit)->get();

            if ($questions->isEmpty()) {
                $questions = ToeflQuestion::with('skill')->where('section', $section)->where('type', $type)->inRandomOrder()->take($limit)->get();
            }
        } else {
            // Kasus 2: Mode Campuran (Part A & Part B) berdasarkan Rasio Resmi TOEFL Section 2 (15 : 25)
            $targetCountA = (int) round($limit * (15.0 / 40.0));
            if ($limit >= 2) {
                $targetCountA = min(max($targetCountA, 1), $limit - 1);
            }

            // 1. Ambil Part A (Sentence Completion)
            $queryA = ToeflQuestion::with('skill')->where('section', $section)->where('type', 'part_a');
            if ($skillId) {
                $queryA->where('skill_id', $skillId);
            }
            $partAQuestions = $queryA->inRandomOrder()->take($targetCountA)->get();

            // Fallback Part A jika filter skill tidak memiliki Part A
            if ($partAQuestions->isEmpty()) {
                $partAQuestions = ToeflQuestion::with('skill')->where('section', $section)->where('type', 'part_a')->inRandomOrder()->take($targetCountA)->get();
            }

            $actualCountA = $partAQuestions->count();
            // Jika stok Part A di DB kurang dari target, alokasikan sisa kuota ke Part B
            $neededCountB = $limit - $actualCountA;

            // 2. Ambil Part B (Written Expression)
            $queryB = ToeflQuestion::with('skill')->where('section', $section)->where('type', 'part_b');
            if ($skillId) {
                $queryB->where('skill_id', $skillId);
            }
            $partBQuestions = $queryB->inRandomOrder()->take($neededCountB)->get();

            if ($partBQuestions->isEmpty()) {
                $partBQuestions = ToeflQuestion::with('skill')->where('section', $section)->where('type', 'part_b')->inRandomOrder()->take($neededCountB)->get();
            }

            // Jika stok Part B juga terbatas, ambil kembali dari Part A yang belum terpakai
            $actualCountB = $partBQuestions->count();
            $totalFound = $actualCountA + $actualCountB;
            if ($totalFound < $limit) {
                $usedIds = $partAQuestions->pluck('id')->merge($partBQuestions->pluck('id'));
                $extraA = ToeflQuestion::with('skill')
                    ->where('section', $section)
                    ->where('type', 'part_a')
                    ->whereNotIn('id', $usedIds)
                    ->inRandomOrder()
                    ->take($limit - $totalFound)
                    ->get();
                $partAQuestions = $partAQuestions->merge($extraA);
            }

            // Gabungkan secara SEKUENSIAL: Part A SELALU di awal, diikuti Part B di akhir
            $questions = $partAQuestions->concat($partBQuestions);
        }

        return $questions->values()->map(function ($q, $index) {
            return [
                'id' => $q->id,
                'index' => $index + 1,
                'type' => $q->type,
                'cluster_id' => $q->cluster_id,
                'module_code' => $q->module_code,
                'sentence' => $q->sentence,
                'options' => $q->options,
                'correct_answer' => $q->correct_answer,
                'trap_type' => $q->trap_type,
                'explanation' => $q->explanation,
                'skill_title' => $q->skill?->title,
                'skill_formula' => $q->skill?->formula,
            ];
        })->toArray();
    }

    /**
     * Submit user answers, score the session, and save records.
     */
    public function submitSession(User $user, array $data): array
    {
        $section = $data['section'] ?? 'structure';
        $sessionType = $data['session_type'] ?? 'standard';
        $skillId = !empty($data['skill_id']) ? (int) $data['skill_id'] : null;
        $timeSpentSeconds = (int) ($data['time_spent_seconds'] ?? 0);
        $userAnswers = $data['answers'] ?? []; // [{question_id: 1, answer: 'A', time_taken: 15}, ...]
        $aiModelUsed = $data['ai_model_used'] ?? null;

        $questionIds = collect($userAnswers)->pluck('question_id')->filter()->unique();
        $questions = ToeflQuestion::with('skill')->whereIn('id', $questionIds)->get()->keyBy('id');

        $totalQuestions = count($userAnswers);
        $correctCount = 0;
        $detailedResults = [];

        foreach ($userAnswers as $ans) {
            $qId = $ans['question_id'] ?? null;
            $selected = strtoupper(trim($ans['answer'] ?? ''));
            $timeTaken = (int) ($ans['time_taken'] ?? 0);

            $question = $questions->get($qId);
            $isCorrect = false;

            if ($question) {
                $isCorrect = ($selected === strtoupper(trim($question->correct_answer)));
                if ($isCorrect) {
                    $correctCount++;
                }

                $detailedResults[] = [
                    'question_id' => $question->id,
                    'sentence' => $question->sentence,
                    'type' => $question->type,
                    'options' => $question->options,
                    'user_answer' => $selected,
                    'correct_answer' => $question->correct_answer,
                    'is_correct' => $isCorrect,
                    'trap_type' => $question->trap_type,
                    'explanation' => $question->explanation,
                    'skill_title' => $question->skill?->title,
                    'time_taken' => $timeTaken,
                ];
            }
        }

        $accuracy = $totalQuestions > 0 ? round(($correctCount / $totalQuestions) * 100, 2) : 0.00;
        $scaledScore = ToeflPracticeSession::calculateScaledScore($correctCount, $totalQuestions);

        // Persist session
        $session = ToeflPracticeSession::create([
            'user_id' => $user->id,
            'section' => $section,
            'session_type' => $sessionType,
            'skill_id' => $skillId,
            'total_questions' => $totalQuestions,
            'correct_count' => $correctCount,
            'accuracy_percentage' => $accuracy,
            'toefl_scaled_score' => $scaledScore,
            'time_spent_seconds' => $timeSpentSeconds,
            'ai_model_used' => $aiModelUsed,
            'completed_at' => now(),
        ]);

        // Persist answers
        $answerRecords = [];
        foreach ($userAnswers as $ans) {
            $qId = $ans['question_id'] ?? null;
            $selected = strtoupper(trim($ans['answer'] ?? ''));
            $timeTaken = (int) ($ans['time_taken'] ?? 0);
            $question = $questions->get($qId);

            if ($question) {
                $isCorrect = ($selected === strtoupper(trim($question->correct_answer)));
                $answerRecords[] = [
                    'session_id' => $session->id,
                    'question_id' => $question->id,
                    'user_answer' => $selected ?: null,
                    'is_correct' => $isCorrect,
                    'time_taken_seconds' => $timeTaken,
                    'created_at' => now(),
                ];
            }
        }

        if (!empty($answerRecords)) {
            ToeflPracticeAnswer::insert($answerRecords);
        }

        return [
            'session_id' => $session->id,
            'total_questions' => $totalQuestions,
            'correct_count' => $correctCount,
            'accuracy_percentage' => $accuracy,
            'toefl_scaled_score' => $scaledScore,
            'time_spent_seconds' => $timeSpentSeconds,
            'detailed_results' => $detailedResults,
        ];
    }

    /**
     * Get review details for a specific session.
     */
    public function getSessionReview(User $user, int $sessionId): ?array
    {
        $session = ToeflPracticeSession::with(['skill', 'answers.question.skill'])
            ->where('id', $sessionId)
            ->where('user_id', $user->id)
            ->first();

        if (!$session) {
            return null;
        }

        $answers = $session->answers->map(function ($ans) {
            $q = $ans->question;
            return [
                'question_id' => $q->id,
                'sentence' => $q->sentence,
                'type' => $q->type,
                'options' => $q->options,
                'user_answer' => $ans->user_answer,
                'correct_answer' => $q->correct_answer,
                'is_correct' => (bool) $ans->is_correct,
                'trap_type' => $q->trap_type,
                'explanation' => $q->explanation,
                'skill_title' => $q->skill?->title,
                'time_taken' => $ans->time_taken_seconds,
            ];
        });

        return [
            'id' => $session->id,
            'section' => $session->section,
            'session_type' => $session->session_type,
            'skill_title' => $session->skill?->title,
            'total_questions' => $session->total_questions,
            'correct_count' => $session->correct_count,
            'accuracy_percentage' => (float) $session->accuracy_percentage,
            'toefl_scaled_score' => $session->toefl_scaled_score,
            'time_spent_seconds' => $session->time_spent_seconds,
            'ai_model_used' => $session->ai_model_used,
            'completed_at' => $session->completed_at?->format('d M Y, H:i'),
            'answers' => $answers,
        ];
    }
}
