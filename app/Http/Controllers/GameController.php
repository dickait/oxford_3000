<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\WordSense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GameController extends Controller
{
    /**
     * Helper untuk mengambil data kata terstruktur untuk Spell Blaster.
     */
    private function getSpellBlasterWords(string $tier = 'all', int $limit = 200, array $excludeIds = []): array
    {
        $query = WordSense::with('word');

        if ($tier === 'beginner') {
            $query->whereIn('cefr', ['A1', 'A2']);
        } elseif ($tier === 'intermediate') {
            $query->whereIn('cefr', ['B1', 'B2']);
        } elseif ($tier === 'advanced') {
            $query->where('cefr', 'C1');
        }

        if (!empty($excludeIds)) {
            $query->whereNotIn('id', $excludeIds);
        }

        $senses = $query->inRandomOrder()
            ->take($limit)
            ->get()
            ->filter(fn ($sense) => !empty($sense->word?->clean_word) && strlen(trim($sense->word->clean_word)) >= 3)
            ->map(fn ($sense) => [
                'id' => $sense->id,
                'word' => strtoupper(trim($sense->word->clean_word)),
                'headword' => $sense->word->headword,
                'ipa' => $sense->word->ipa,
                'pos' => $sense->pos,
                'cefr' => $sense->cefr,
                'meaning' => $sense->meaning_id,
                'definition' => $sense->definition_id,
                'example' => $sense->example_en,
            ])
            ->values()
            ->toArray();

        // Jika excludeIds membuat kuota terlalu sedikit, lakukan query fallback tanpa filter exclude
        if (count($senses) < 10 && !empty($excludeIds)) {
            return $this->getSpellBlasterWords($tier, $limit, []);
        }

        return $senses;
    }

    /**
     * Tampilkan arena permainan Spell Blaster Speed Challenge.
     */
    public function spellBlaster(Request $request): Response
    {
        $user = $request->user();
        $tier = $request->query('tier', 'all');

        // Muat pool awal 200 kata acak
        $words = $this->getSpellBlasterWords($tier, 200);

        $personalBest = GameSession::where('user_id', $user->id)
            ->where('game_type', 'spell_blaster')
            ->max('score') ?? 0;

        return Inertia::render('Games/SpellBlaster', [
            'words' => $words,
            'personalBest' => (int) $personalBest,
            'selectedTier' => $tier,
        ]);
    }

    /**
     * Endpoint API untuk background fetch kata baru saat sisa 10% kata.
     */
    public function fetchWords(Request $request): JsonResponse
    {
        $tier = $request->query('tier', 'all');
        $excludeIds = $request->input('exclude_ids', []);
        if (is_string($excludeIds)) {
            $excludeIds = array_filter(explode(',', $excludeIds));
        }

        $words = $this->getSpellBlasterWords($tier, 150, (array) $excludeIds);

        return response()->json([
            'words' => $words,
        ]);
    }

    /**
     * Catat hasil sesi permainan Spell Blaster dan berikan reward XP.
     */
    public function completeSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0'],
            'correct_count' => ['required', 'integer', 'min:0'],
            'total_questions' => ['required', 'integer', 'min:0'],
            'accuracy' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_combo' => ['required', 'integer', 'min:0'],
            'duration_seconds' => ['required', 'integer', 'min:1'],
        ]);

        $user = $request->user();

        // Hitung XP terkalibrasi aman: 10 XP per kata benar + bonus 2% dari score (maks 250 XP per sesi 60 detik)
        $xpEarned = min(250, (int) round(($validated['correct_count'] * 10) + ($validated['score'] * 0.02)));

        // Cek apakah skor saat ini adalah rekor pribadi baru
        $previousBest = GameSession::where('user_id', $user->id)
            ->where('game_type', 'spell_blaster')
            ->max('score') ?? 0;

        $isNewHighScore = $validated['score'] > $previousBest && $validated['score'] > 0;

        // Simpan sesi game
        $session = GameSession::create([
            'user_id' => $user->id,
            'game_type' => 'spell_blaster',
            'score' => $validated['score'],
            'correct_count' => $validated['correct_count'],
            'total_questions' => $validated['total_questions'],
            'accuracy' => $validated['accuracy'],
            'max_combo' => $validated['max_combo'],
            'duration_seconds' => $validated['duration_seconds'],
            'xp_earned' => $xpEarned,
        ]);

        // Perbarui XP dan Level Pengguna
        $user->xp = ($user->xp ?? 0) + $xpEarned;

        // Formula Level: Level N membutuhkan 100 * (N ^ 1.5) XP
        while (true) {
            $nextLevelThreshold = (int) (100 * pow(($user->level ?? 1) + 1, 1.5));
            if ($user->xp >= $nextLevelThreshold) {
                $user->level = ($user->level ?? 1) + 1;
            } else {
                break;
            }
        }

        // Perbarui Streak Harian
        $today = now()->startOfDay();
        $lastStudy = $user->last_study_date ? $user->last_study_date->startOfDay() : null;

        if (! $lastStudy) {
            $user->streak_count = 1;
            $user->best_streak = 1;
            $user->last_study_date = now();
        } elseif ($lastStudy->equalTo($today->copy()->subDay())) {
            $user->streak_count = ($user->streak_count ?? 0) + 1;
            if ($user->streak_count > ($user->best_streak ?? 0)) {
                $user->best_streak = $user->streak_count;
            }
            $user->last_study_date = now();
        } elseif (! $lastStudy->equalTo($today)) {
            // Absen lebih dari 1 hari
            if (($user->streak_freeze_count ?? 0) > 0) {
                $user->streak_freeze_count--;
            } else {
                $user->streak_count = 1;
            }
            $user->last_study_date = now();
        }

        $user->save();

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'xp_earned' => $xpEarned,
            'new_xp' => $user->xp,
            'new_level' => $user->level,
            'is_new_high_score' => $isNewHighScore,
            'previous_best' => (int) $previousBest,
        ]);
    }
}
