<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\StudyLog;
use App\Models\UserWordProgress;
use App\Models\WordSense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearnController extends Controller
{
    /**
     * Tampilkan halaman Flashcard Harian (Pelajari 5 Kata Baru).
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tier = (string) ($request->input('tier') ?? $request->input('level') ?? 'mixed');
        $pos = (string) ($request->input('pos') ?? $request->input('type') ?? 'all');

        $cefrLevels = match ($tier) {
            'beginner' => ['A1', 'A2'],
            'intermediate' => ['B1', 'B2'],
            'advanced' => ['C1'],
            default => ['A1', 'A2', 'B1', 'B2', 'C1'],
        };

        $applyPosFilter = function ($query) use ($pos) {
            return match ($pos) {
                'noun' => $query->where('pos', 'not like', '%pronoun%')->where(function ($q) {
                    $q->where('pos', 'noun')->orWhere('pos', 'like', '%noun%');
                }),
                'verb' => $query->where('pos', 'not like', '%adverb%')->where(function ($q) {
                    $q->where('pos', 'verb')->orWhere('pos', 'like', '%verb%');
                }),
                'adjective', 'adj' => $query->where(function ($q) {
                    $q->where('pos', 'adjective')->orWhere('pos', 'like', '%adj%');
                }),
                'adverb' => $query->where(function ($q) {
                    $q->where('pos', 'adverb')->orWhere('pos', 'like', '%adverb%');
                }),
                'other' => $query->where('pos', 'not like', '%noun%')
                    ->where('pos', 'not like', '%verb%')
                    ->where('pos', 'not like', '%adj%')
                    ->where('pos', 'not like', '%adverb%'),
                default => $query,
            };
        };

        // Ambil 5 kata yang belum pernah dipelajari pengguna pada tier & pos yang dipilih secara acak (random)
        $wordsQuery = WordSense::with('word')
            ->whereIn('cefr', $cefrLevels)
            ->whereDoesntHave('progress', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        
        $wordsQuery = $applyPosFilter($wordsQuery);
        $words = $wordsQuery->inRandomOrder()->take(5)->get();

        // Fallback 1 jika semua kata di filter tersebut sudah dipelajari: ambil kata di Box 1
        if ($words->isEmpty()) {
            $fallbackQuery = WordSense::with('word')
                ->whereIn('cefr', $cefrLevels)
                ->whereHas('progress', function ($q) use ($user) {
                    $q->where('user_id', $user->id)->where('box_level', 1);
                });
            $fallbackQuery = $applyPosFilter($fallbackQuery);
            $words = $fallbackQuery->inRandomOrder()->take(5)->get();
        }

        // Fallback 2: ambil kata apapun di tier & pos tersebut
        if ($words->isEmpty()) {
            $fallbackQuery = WordSense::with('word')->whereIn('cefr', $cefrLevels);
            $fallbackQuery = $applyPosFilter($fallbackQuery);
            $words = $fallbackQuery->inRandomOrder()->take(5)->get();
        }

        // Fallback 3: jika POS kosong untuk tier tsb, ambil kata apa saja di tier tsb
        if ($words->isEmpty()) {
            $words = WordSense::with('word')
                ->whereIn('cefr', $cefrLevels)
                ->inRandomOrder()
                ->take(5)
                ->get();
        }

        // Fallback 4 jika tier kosong sama sekali: ambil kata apa saja
        if ($words->isEmpty()) {
            $words = WordSense::with('word')
                ->inRandomOrder()
                ->take(5)
                ->get();
        }

        $formattedWords = $words->map(function ($sense) {
            $exampleId = $sense->example_id;
            if ($exampleId && str_contains(strtolower($exampleId), 'contoh kalimat untuk')) {
                $exampleId = null;
            }

            return [
                'id' => $sense->id,
                'word_id' => $sense->word_id,
                'headword' => $sense->word->headword ?? '',
                'clean_word' => $sense->word->clean_word ?? '',
                'clarification' => $sense->word->clarification ?? null,
                'ipa' => $sense->word->ipa ?? null,
                'pronunciation_id' => $sense->word->pronunciation_id ?? null,
                'pos' => $sense->pos,
                'cefr' => $sense->cefr,
                'meaning_id' => $sense->meaning_id,
                'definition_id' => $sense->definition_id,
                'example_en' => $sense->example_en,
                'example_id' => $exampleId,
            ];
        });

        return Inertia::render('Learn/Index', [
            'words' => $formattedWords,
            'dailyGoal' => 5,
            'streakCount' => $user->streak_count ?? 0,
            'hasStudiedToday' => $user->hasStudiedToday(),
            'selectedTier' => $tier,
            'selectedPos' => $pos,
        ]);
    }

    /**
     * Simpan hasil penyelesaian sesi belajar 5 kata ke database (Box 1 + XP + Streak).
     */
    public function complete(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sense_ids' => ['required', 'array', 'min:1'],
            'sense_ids.*' => ['integer', 'exists:word_senses,id'],
            'duration_seconds' => ['nullable', 'integer', 'min:1'],
        ]);

        $user = $request->user();
        $senseIds = $validated['sense_ids'];
        $duration = $validated['duration_seconds'] ?? 60;

        // 1. Masukkan ke tabel user_word_progress (Box 1, interval 1 hari)
        $senses = WordSense::whereIn('id', $senseIds)->get();

        $today = now()->toDateString();

        foreach ($senseIds as $senseId) {
            $progress = UserWordProgress::firstOrNew([
                'user_id' => $user->id,
                'word_sense_id' => $senseId,
            ]);

            $progress->box_level = 1;
            $progress->interval_days = 1;
            $progress->next_review_at = now()->addDay();
            $progress->last_reviewed_at = now();
            $progress->status = 'learning';
            $progress->review_count = ($progress->review_count ?? 0) + 1;
            $progress->save();

            // Catat ke study_logs untuk kalender aktivitas harian
            StudyLog::firstOrCreate([
                'user_id' => $user->id,
                'word_sense_id' => $senseId,
                'studied_date' => $today,
            ], [
                'session_type' => 'learn',
            ]);
        }

        // 2. Berikan Reward XP Berbasis Bobot CEFR per Kata
        $xpEarned = $senses->isNotEmpty()
            ? (int) $senses->sum(fn ($s) => WordSense::getCefrXpWeight($s->cefr, 'learn'))
            : count($senseIds) * 10;

        $user->addXp($xpEarned);

        // 3. Perbarui Streak Harian
        $user->recordStudySession();

        // 4. Catat Sesi ke game_sessions
        GameSession::create([
            'user_id' => $user->id,
            'game_type' => 'learn_new',
            'score' => 100,
            'correct_count' => count($senseIds),
            'total_questions' => count($senseIds),
            'accuracy' => 100.0,
            'max_combo' => count($senseIds),
            'duration_seconds' => $duration,
            'xp_earned' => $xpEarned,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Hebat! " . count($senseIds) . " kosakata baru berhasil dipelajari dan masuk ke Leitner Box 1 (+{$xpEarned} XP).",
            'xp_earned' => $xpEarned,
            'new_xp' => $user->xp,
            'new_level' => $user->level,
            'streak_count' => $user->streak_count,
        ]);
    }
}
