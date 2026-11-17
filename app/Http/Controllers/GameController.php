<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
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
     * Catat hasil sesi permainan Spell Blaster dan berikan reward XP organik berbasis CEFR.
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
            'completed_words' => ['nullable', 'array'],
            'completed_words.*.cefr' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $completedWords = $validated['completed_words'] ?? [];

        // 1. Hitung Base XP per Kata Berbasis Bobot CEFR
        $baseWordXp = 0;
        if (!empty($completedWords)) {
            foreach ($completedWords as $cw) {
                $baseWordXp += WordSense::getCefrXpWeight($cw['cefr'] ?? 'A1', 'game');
            }
        } else {
            $baseWordXp = $validated['correct_count'] * 8;
        }

        // 2. Bonus Performa (Akurasi & Max Combo)
        $accuracyBonus = 0;
        if ($validated['accuracy'] >= 90) {
            $accuracyBonus = 15;
        } elseif ($validated['accuracy'] >= 75) {
            $accuracyBonus = 8;
        }

        $comboBonus = 0;
        if ($validated['max_combo'] >= 10) {
            $comboBonus = 15;
        } elseif ($validated['max_combo'] >= 5) {
            $comboBonus = 5;
        }

        $xpEarned = (int) ($baseWordXp + $accuracyBonus + $comboBonus);

        // Sanity check backend: Cegah anomali data jika terjadi manipulasi request
        $maxReasonableXp = max(50, ($validated['duration_seconds'] * 25));
        $xpEarned = min($xpEarned, $maxReasonableXp);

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

        // Perbarui XP & Level Pengguna (menggunakan kurva level 1-100 baru)
        $user->addXp($xpEarned);

        // Perbarui Streak Harian
        $user->recordStudySession();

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

    /**
     * Tampilkan halaman game Sentence Scramble (TOEFL Structure).
     */
    public function sentenceScramble(Request $request): Response
    {
        $user = $request->user();

        $personalBest = GameSession::where('user_id', $user->id)
            ->where('game_type', 'sentence_scramble')
            ->max('score') ?? 0;

        $skills = ToeflSkill::where('section', 'structure')
            ->orderBy('sort_order', 'asc')
            ->get(['id', 'cluster_id', 'module_code', 'title']);

        $puzzles = ToeflQuestion::where('section', 'structure')
            ->where('type', 'part_a')
            ->inRandomOrder()
            ->limit(440)
            ->get(['id', 'skill_id', 'cluster_id', 'module_code', 'sentence', 'options', 'correct_answer', 'trap_type', 'explanation'])
            ->map(function (ToeflQuestion $q) {
                $options = is_array($q->options) ? $q->options : [];
                $correctText = null;
                $decoyText = null;

                foreach ($options as $opt) {
                    if (($opt['id'] ?? '') === $q->correct_answer) {
                        $correctText = trim((string) ($opt['text'] ?? ''));
                    } elseif ($decoyText === null && !empty($opt['text'])) {
                        $decoyText = trim((string) $opt['text']);
                    }
                }

                if (!$correctText || !str_contains($q->sentence, '_______')) {
                    return null;
                }

                $fullSentence = preg_replace('/_+/', $correctText, $q->sentence, 1);
                $chunks = $this->buildPhraseChunks($fullSentence);

                if (count($chunks) < 4) {
                    return null;
                }

                return [
                    'id' => $q->id,
                    'skill_id' => (int) $q->skill_id,
                    'cluster_id' => (int) $q->cluster_id,
                    'module_code' => $q->module_code,
                    'full_sentence' => $fullSentence,
                    'chunks' => $chunks,
                    'decoy' => $decoyText,
                    'trap_type' => $q->trap_type,
                    'explanation' => $q->explanation,
                ];
            })
            ->filter()
            ->values()
            ->all();

        return Inertia::render('Games/SentenceScramble', [
            'puzzles' => $puzzles,
            'skills' => $skills,
            'personalBest' => (int) $personalBest,
        ]);
    }

    /**
     * Simpan hasil sesi permainan Sentence Scramble & berikan XP.
     */
    public function completeSentenceScramble(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'score' => 'required|integer|min:0',
            'correct_count' => 'required|integer|min:0',
            'total_questions' => 'required|integer|min:0',
            'accuracy' => 'required|numeric|min:0|max:100',
            'max_combo' => 'required|integer|min:0',
            'duration_seconds' => 'required|integer|min:0',
            'mode' => 'required|string|in:time,survival',
        ]);

        $user = $request->user();

        $previousBest = GameSession::where('user_id', $user->id)
            ->where('game_type', 'sentence_scramble')
            ->max('score') ?? 0;

        $isNewHighScore = $validated['score'] > $previousBest && $validated['score'] > 0;
        $xpEarned = min(350, (int) round($validated['score'] / 15));

        $session = GameSession::create([
            'user_id' => $user->id,
            'game_type' => 'sentence_scramble',
            'mode' => $validated['mode'],
            'score' => $validated['score'],
            'correct_count' => $validated['correct_count'],
            'total_questions' => $validated['total_questions'],
            'accuracy' => $validated['accuracy'],
            'max_combo' => $validated['max_combo'],
            'duration_seconds' => $validated['duration_seconds'],
            'xp_earned' => $xpEarned,
        ]);

        $user->addXp($xpEarned);
        $user->recordStudySession();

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

    /**
     * Pecah kalimat TOEFL utuh menjadi 4-7 blok frasa yang alami.
     *
     * @return array<int, string>
     */
    private function buildPhraseChunks(string $sentence): array
    {
        $words = preg_split('/\s+/', trim($sentence)) ?: [];
        $count = count($words);
        if ($count < 6) {
            return $words;
        }

        $targetChunks = $count >= 18 ? 6 : ($count >= 12 ? 5 : 4);
        $chunkSize = (int) ceil($count / $targetChunks);
        $chunks = [];

        for ($i = 0; $i < $count; $i += $chunkSize) {
            $slice = array_slice($words, $i, $chunkSize);
            $chunks[] = implode(' ', $slice);
        }

        return $chunks;
    }
}
