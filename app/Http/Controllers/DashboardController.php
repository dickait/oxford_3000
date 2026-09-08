<?php

namespace App\Http\Controllers;

use App\Models\StudyLog;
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

        // Level & XP Formula: Level 1-100 (50 * (L-1)^2 + 15 * (L-1)^2.2)
        $currentLevel = $user->level ?? 1;
        $currentXp = $user->xp ?? 0;
        $xpForCurrentLevel = \App\Models\User::getRequiredXpForLevel($currentLevel);
        $xpForNextLevel = \App\Models\User::getRequiredXpForLevel($currentLevel + 1);

        $xpInLevel = max(0, $currentXp - $xpForCurrentLevel);
        $xpLevelDiff = max(1, $xpForNextLevel - $xpForCurrentLevel);
        $levelProgressPercentage = min(100, max(0, (int) round(($xpInLevel / $xpLevelDiff) * 100)));
        $rankDetails = $user->rank_details;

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

        // 5 kata yang direkomendasikan untuk dipelajari hari ini (diacak)
        $recommendedWords = WordSense::with('word')
            ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $user->id))
            ->inRandomOrder()
            ->take(5)
            ->get()
            ->map(fn ($sense) => [
                'id' => $sense->id,
                'word' => $sense->word->clean_word,
                'headword' => $sense->word->headword,
                'ipa' => $sense->word->ipa,
                'pos' => $sense->pos,
                'cefr' => $sense->cefr,
                'meaning' => $sense->meaning_id,
                'definition' => $sense->definition_id,
                'example' => $sense->example_en,
            ]);

        // Statistik kata per difficulty tier untuk modal pemilihan level
        $tierDefinitions = [
            'beginner' => ['A1', 'A2'],
            'intermediate' => ['B1', 'B2'],
            'advanced' => ['C1'],
            'mixed' => ['A1', 'A2', 'B1', 'B2', 'C1'],
        ];

        $tierStats = [];
        foreach ($tierDefinitions as $tierKey => $tierCefrs) {
            $totalInTier = WordSense::whereIn('cefr', $tierCefrs)->count();
            $unseenInTier = WordSense::whereIn('cefr', $tierCefrs)
                ->whereDoesntHave('progress', fn ($q) => $q->where('user_id', $user->id))
                ->count();

            $tierStats[$tierKey] = [
                'total' => $totalInTier,
                'unseen' => $unseenInTier,
                'mastered' => WordSense::whereIn('cefr', $tierCefrs)
                    ->whereHas('progress', fn ($q) => $q->where('user_id', $user->id)->where('status', 'mastered'))
                    ->count(),
            ];
        }

        // Data Kalender Aktivitas Belajar Bulan Ini
        $startOfMonth = now()->startOfMonth()->toDateString();
        $endOfMonth = now()->endOfMonth()->toDateString();

        $monthlyStudyLogs = StudyLog::with(['sense.word'])
            ->where('user_id', $user->id)
            ->whereBetween('studied_date', [$startOfMonth, $endOfMonth])
            ->orderBy('studied_date')
            ->get();

        $studyCalendarDays = [];
        foreach ($monthlyStudyLogs as $log) {
            $dateKey = $log->studied_date->format('Y-m-d');
            if (!isset($studyCalendarDays[$dateKey])) {
                $studyCalendarDays[$dateKey] = [];
            }
            if ($log->sense && $log->sense->word) {
                $studyCalendarDays[$dateKey][] = [
                    'id' => $log->sense->id,
                    'word' => $log->sense->word->clean_word ?: $log->sense->word->headword,
                    'meaning' => $log->sense->meaning_id,
                    'pos' => $log->sense->pos,
                    'cefr' => $log->sense->cefr,
                ];
            }
        }

        $studyCalendar = [
            'month' => now()->format('Y-m'),
            'year' => (int) now()->format('Y'),
            'monthIndex' => (int) now()->format('n') - 1,
            'monthName' => now()->translatedFormat('F Y'),
            'activeDaysCount' => count($studyCalendarDays),
            'totalWordsThisMonth' => $monthlyStudyLogs->count(),
            'days' => $studyCalendarDays,
        ];

        $chartData = $this->getChartData($user, $request);

        return Inertia::render('Dashboard', [
            'stats' => [
                'xp' => $currentXp,
                'level' => $currentLevel,
                'rankTitle' => $rankDetails['title'] . ' ' . $rankDetails['badge'],
                'rankDetails' => $rankDetails,
                'levelProgressPercentage' => $levelProgressPercentage,
                'xpForNextLevel' => $xpForNextLevel,
                'xpNeededForNext' => max(0, $xpForNextLevel - $currentXp),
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
            'tierStats' => $tierStats,
            'allTiers' => \App\Models\User::getAllTiers(),
            'recommendedWords' => $recommendedWords,
            'studyCalendar' => $studyCalendar,
            'chartData' => $chartData,
        ]);
    }

    /**
     * Menghitung data aktivitas belajar harian berdasarkan Part of Speech (POS)
     */
    private function getChartData($user, Request $request): array
    {
        $chartRange = $request->query('chart_range', '7d');
        $today = now()->startOfDay();

        switch ($chartRange) {
            case '3d':
                $startDate = $today->copy()->subDays(2);
                $endDate = $today->copy();
                break;
            case '30d':
                $startDate = $today->copy()->subDays(29);
                $endDate = $today->copy();
                break;
            case '6m':
                $startDate = $today->copy()->subMonths(6);
                $endDate = $today->copy();
                break;
            case '1y':
                $startDate = $today->copy()->subYears(1);
                $endDate = $today->copy();
                break;
            case 'custom':
                $rawStart = $request->query('start_date');
                $rawEnd = $request->query('end_date');
                try {
                    $startDate = $rawStart ? \Carbon\Carbon::parse($rawStart)->startOfDay() : $today->copy()->subDays(6);
                    $endDate = $rawEnd ? \Carbon\Carbon::parse($rawEnd)->startOfDay() : $today->copy();
                    if ($startDate->gt($endDate)) {
                        [$startDate, $endDate] = [$endDate, $startDate];
                    }
                } catch (\Exception $e) {
                    $startDate = $today->copy()->subDays(6);
                    $endDate = $today->copy();
                    $chartRange = '7d';
                }
                break;
            case '7d':
            default:
                $chartRange = '7d';
                $startDate = $today->copy()->subDays(6);
                $endDate = $today->copy();
                break;
        }

        $startDateStr = $startDate->toDateString();
        $endDateStr = $endDate->toDateString();

        $diffInDays = $startDate->diffInDays($endDate);
        if ($diffInDays > 370) {
            $startDate = $endDate->copy()->subDays(370);
            $startDateStr = $startDate->toDateString();
        }

        $studyLogs = StudyLog::query()
            ->join('word_senses', 'study_logs.word_sense_id', '=', 'word_senses.id')
            ->where('study_logs.user_id', $user->id)
            ->whereDate('study_logs.studied_date', '>=', $startDateStr)
            ->whereDate('study_logs.studied_date', '<=', $endDateStr)
            ->selectRaw('DATE(study_logs.studied_date) as studied_date, word_senses.pos, COUNT(*) as total')
            ->groupBy(\Illuminate\Support\Facades\DB::raw('DATE(study_logs.studied_date)'), 'word_senses.pos')
            ->orderBy(\Illuminate\Support\Facades\DB::raw('DATE(study_logs.studied_date)'))
            ->get();

        $logsByDate = [];
        $posTotalCount = [];
        $totalWordsInRange = 0;

        foreach ($studyLogs as $log) {
            $d = \Carbon\Carbon::parse($log->studied_date)->toDateString();
            $pos = strtolower(trim($log->pos ?? 'other'));
            $count = (int) $log->total;

            if (!isset($logsByDate[$d])) {
                $logsByDate[$d] = [];
            }
            $logsByDate[$d][$pos] = ($logsByDate[$d][$pos] ?? 0) + $count;

            $posTotalCount[$pos] = ($posTotalCount[$pos] ?? 0) + $count;
            $totalWordsInRange += $count;
        }

        $days = [];
        $current = $startDate->copy();
        $maxDailyCount = 0;
        $activeDaysCount = 0;

        while ($current->lte($endDate)) {
            $dateStr = $current->toDateString();
            $breakdown = $logsByDate[$dateStr] ?? [];
            $dayTotal = array_sum($breakdown);

            if ($dayTotal > 0) {
                $activeDaysCount++;
            }
            if ($dayTotal > $maxDailyCount) {
                $maxDailyCount = $dayTotal;
            }

            $days[] = [
                'date' => $dateStr,
                'shortDate' => $current->translatedFormat('d M'),
                'dayName' => $current->translatedFormat('D'),
                'fullDate' => $current->translatedFormat('l, d F Y'),
                'isToday' => $current->isToday(),
                'total' => $dayTotal,
                'posBreakdown' => $breakdown,
            ];

            $current->addDay();
        }

        arsort($posTotalCount);
        $posSummary = [];
        foreach ($posTotalCount as $pos => $cnt) {
            $posSummary[] = [
                'pos' => $pos,
                'count' => $cnt,
                'percentage' => $totalWordsInRange > 0 ? round(($cnt / $totalWordsInRange) * 100, 1) : 0,
            ];
        }

        return [
            'range' => $chartRange,
            'startDate' => $startDateStr,
            'endDate' => $endDateStr,
            'totalWords' => $totalWordsInRange,
            'activeDays' => $activeDaysCount,
            'totalDays' => count($days),
            'maxDailyCount' => $maxDailyCount,
            'posSummary' => $posSummary,
            'dominantPos' => count($posSummary) > 0 ? $posSummary[0]['pos'] : null,
            'days' => $days,
        ];
    }
}
