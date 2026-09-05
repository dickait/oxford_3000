<?php

namespace App\Http\Controllers;

use App\Models\UserWordProgress;
use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Level & XP Formula: Level = 100 * (level ^ 1.5)
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;
        $xpForNextLevel = (int) (100 * pow($currentLevel + 1, 1.5));
        $xpForCurrentLevel = (int) (100 * pow($currentLevel, 1.5));
        $levelProgressPercentage = min(100, max(0, (int) ((($currentXp - $xpForCurrentLevel) / max(1, $xpForNextLevel - $xpForCurrentLevel)) * 100)));

        // SRS Due Review Count
        $dueReviewCount = UserWordProgress::where('user_id', $user->id)
            ->dueForReview()
            ->count();

        // Total kata berdasarkan status
        $masteredCount = UserWordProgress::where('user_id', $user->id)
            ->mastered()
            ->count();

        $learningCount = UserWordProgress::where('user_id', $user->id)
            ->learning()
            ->count();

        $weakCount = UserWordProgress::where('user_id', $user->id)
            ->weak()
            ->count();

        $totalWordsInApp = Word::count();

        // Progres per level CEFR
        $cefrStats = [];
        $levels = ['A1', 'A2', 'B1', 'B2', 'C1'];
        foreach ($levels as $lvl) {
            $totalInLevel = WordSense::where('cefr', $lvl)->count();
            $masteredInLevel = UserWordProgress::where('user_id', $user->id)
                ->where('status', 'mastered')
                ->whereHas('sense', fn ($q) => $q->where('cefr', $lvl))
                ->count();

            $cefrStats[$lvl] = [
                'level' => $lvl,
                'total' => $totalInLevel,
                'mastered' => $masteredInLevel,
                'percentage' => $totalInLevel > 0 ? round(($masteredInLevel / $totalInLevel) * 100, 1) : 0,
            ];
        }

        // 5 kata yang direkomendasikan untuk dipelajari hari ini
        $recommendedWords = WordSense::with('word')
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('id')
            ->take(5)
            ->get()
            ->map(fn ($sense) => [
                'id' => $sense->id,
                'word' => $sense->word->clean_word,
                'headword' => $sense->word->headword,
                'pos' => $sense->pos,
                'cefr' => $sense->cefr,
                'meaning' => $sense->meaning_id,
                'definition' => $sense->definition_id,
                'example' => $sense->example_en,
            ]);

        return Inertia::render('Dashboard', [
            'stats' => [
                'xp' => $currentXp,
                'level' => $currentLevel,
                'levelProgressPercentage' => $levelProgressPercentage,
                'xpForNextLevel' => $xpForNextLevel,
                'streakCount' => $user->streak_count ?? 0,
                'bestStreak' => $user->best_streak ?? 0,
                'streakFreezeCount' => $user->streak_freeze_count ?? 0,
                'hasStudiedToday' => $user->last_study_date && $user->last_study_date->isToday(),
                'dueReviewCount' => $dueReviewCount,
                'masteredCount' => $masteredCount,
                'learningCount' => $learningCount,
                'weakCount' => $weakCount,
                'totalWordsInApp' => $totalWordsInApp,
            ],
            'cefrStats' => $cefrStats,
            'recommendedWords' => $recommendedWords,
        ]);
    }
}
