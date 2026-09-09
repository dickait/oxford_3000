<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\JournalSentence;
use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    /**
     * Tampilkan daftar seluruh jurnal harian pengguna.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $month = $request->input('month', '');

        $query = $user->journals()
            ->with(['sentences.word'])
            ->orderBy('entry_date', 'desc')
            ->orderBy('id', 'desc');

        if ($search !== '') {
            $likeOperator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('title', $likeOperator, "%{$search}%")
                    ->orWhere('content', $likeOperator, "%{$search}%")
                    ->orWhereHas('sentences', function ($sq) use ($search, $likeOperator) {
                        $sq->where('target_word', $likeOperator, "%{$search}%")
                            ->orWhere('sentence', $likeOperator, "%{$search}%")
                            ->orWhere('translation', $likeOperator, "%{$search}%");
                    });
            });
        }

        if ($month && preg_match('/^\d{4}-\d{2}$/', $month)) {
            [$year, $m] = explode('-', $month);
            $query->whereYear('entry_date', $year)->whereMonth('entry_date', $m);
        }

        $journals = $query->paginate(8)
            ->withQueryString()
            ->through(function (Journal $journal) {
                return [
                    'id' => $journal->id,
                    'title' => $journal->title,
                    'content' => $journal->content,
                    'entry_date' => \Illuminate\Support\Carbon::parse($journal->entry_date)->format('Y-m-d'),
                    'entry_date_formatted' => \Illuminate\Support\Carbon::parse($journal->entry_date)->translatedFormat('l, d F Y'),
                    'mood' => $journal->mood,
                    'xp_earned' => (int) $journal->xp_earned,
                    'created_at' => $journal->created_at->diffForHumans(),
                    'sentences' => $journal->sentences->map(function (JournalSentence $sentence) {
                        return [
                            'id' => $sentence->id,
                            'word_id' => $sentence->word_id,
                            'target_word' => $sentence->target_word,
                            'sentence' => $sentence->sentence,
                            'translation' => $sentence->translation,
                            'notes' => $sentence->notes,
                            'ipa' => $sentence->word?->ipa,
                        ];
                    }),
                ];
            });

        $userJournalIds = $user->journals()->pluck('id');

        $stats = [
            'total_journals' => $user->journals()->count(),
            'total_sentences' => JournalSentence::whereIn('journal_id', $userJournalIds)->count(),
            'distinct_words' => JournalSentence::whereIn('journal_id', $userJournalIds)->distinct('target_word')->count('target_word'),
            'has_today_journal' => $user->journals()->whereDate('entry_date', now()->toDateString())->exists(),
        ];

        return Inertia::render('Journal/Index', [
            'journals' => $journals,
            'filters' => [
                'search' => $search,
                'month' => $month,
            ],
            'stats' => $stats,
        ]);
    }

    /**
     * Tampilkan form pembuatan jurnal baru.
     */
    public function create(Request $request): Response
    {
        $user = $request->user();

        // Cari kata yang baru dipelajari hari ini atau baru-baru ini sebagai saran
        $suggestedWords = WordSense::whereIn('id', function ($q) use ($user) {
            $q->select('word_sense_id')
                ->from('study_logs')
                ->where('user_id', $user->id)
                ->latest('studied_date')
                ->limit(20);
        })
            ->with('word')
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->word->id ?? null,
                    'word' => $s->word->clean_word ?? $s->word->headword ?? '',
                    'ipa' => $s->word->ipa ?? null,
                    'meaning' => $s->meaning_id ?? '',
                    'cefr' => $s->cefr ?? 'B1',
                ];
            })
            ->filter(fn ($item) => ! empty($item['word']))
            ->unique('word')
            ->values()
            ->take(8);

        // Fallback jika belum ada riwayat belajar: ambil acak beberapa kata A2/B1
        if ($suggestedWords->isEmpty()) {
            $suggestedWords = WordSense::with('word')
                ->whereIn('cefr', ['A2', 'B1', 'B2'])
                ->inRandomOrder()
                ->take(6)
                ->get()
                ->map(function ($s) {
                    return [
                        'id' => $s->word->id ?? null,
                        'word' => $s->word->clean_word ?? $s->word->headword ?? '',
                        'ipa' => $s->word->ipa ?? null,
                        'meaning' => $s->meaning_id ?? '',
                        'cefr' => $s->cefr ?? 'B1',
                    ];
                });
        }

        return Inertia::render('Journal/Form', [
            'journal' => null,
            'suggestedWords' => $suggestedWords,
            'isEdit' => false,
            'defaultDate' => now()->toDateString(),
        ]);
    }

    /**
     * Simpan jurnal baru ke database beserta contoh kalimatnya.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'entry_date' => ['required', 'date'],
            'mood' => ['nullable', 'string', 'max:30'],
            'sentences' => ['nullable', 'array'],
            'sentences.*.target_word' => ['required', 'string', 'max:100'],
            'sentences.*.sentence' => ['required', 'string', 'max:1000'],
            'sentences.*.translation' => ['nullable', 'string', 'max:1000'],
            'sentences.*.word_id' => ['nullable', 'integer'],
        ]);

        $validSentences = array_filter($validated['sentences'] ?? [], function ($item) {
            return ! empty(trim($item['target_word'] ?? '')) && ! empty(trim($item['sentence'] ?? ''));
        });

        // Hitung perolehan XP: 25 XP dasar jurnal + 10 XP per kalimat praktik
        $xpEarned = 25 + (count($validSentences) * 10);

        $journal = $user->journals()->create([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'entry_date' => $validated['entry_date'],
            'mood' => $validated['mood'] ?? null,
            'xp_earned' => $xpEarned,
        ]);

        foreach ($validSentences as $s) {
            $target = trim($s['target_word']);
            $wordId = $s['word_id'] ?? null;

            if (! $wordId) {
                $matched = Word::where('clean_word', strtolower($target))
                    ->orWhere('headword', strtolower($target))
                    ->first();
                $wordId = $matched?->id;
            }

            $journal->sentences()->create([
                'word_id' => $wordId,
                'target_word' => $target,
                'sentence' => trim($s['sentence']),
                'translation' => ! empty($s['translation']) ? trim($s['translation']) : null,
            ]);
        }

        // Tambahkan XP dan perbarui streak belajar
        $user->addXp($xpEarned);
        $user->recordStudySession();

        return redirect()->route('journals.index')->with(
            'success',
            "Jurnal harian berhasil disimpan! Anda mendapatkan +{$xpEarned} XP ⭐"
        );
    }

    /**
     * Tampilkan form edit jurnal.
     */
    public function edit(Request $request, Journal $journal): Response
    {
        if ($journal->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke jurnal ini.');
        }

        $journal->load(['sentences.word']);

        return Inertia::render('Journal/Form', [
            'journal' => [
                'id' => $journal->id,
                'title' => $journal->title,
                'content' => $journal->content,
                'entry_date' => \Illuminate\Support\Carbon::parse($journal->entry_date)->format('Y-m-d'),
                'mood' => $journal->mood,
                'sentences' => $journal->sentences->map(function ($s) {
                    return [
                        'id' => $s->id,
                        'word_id' => $s->word_id,
                        'target_word' => $s->target_word,
                        'sentence' => $s->sentence,
                        'translation' => $s->translation,
                    ];
                }),
            ],
            'suggestedWords' => [],
            'isEdit' => true,
            'defaultDate' => \Illuminate\Support\Carbon::parse($journal->entry_date)->format('Y-m-d'),
        ]);
    }

    /**
     * Perbarui entri jurnal dan daftar kalimatnya.
     */
    public function update(Request $request, Journal $journal): RedirectResponse
    {
        if ($journal->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke jurnal ini.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'entry_date' => ['required', 'date'],
            'mood' => ['nullable', 'string', 'max:30'],
            'sentences' => ['nullable', 'array'],
            'sentences.*.target_word' => ['required', 'string', 'max:100'],
            'sentences.*.sentence' => ['required', 'string', 'max:1000'],
            'sentences.*.translation' => ['nullable', 'string', 'max:1000'],
            'sentences.*.word_id' => ['nullable', 'integer'],
        ]);

        $journal->update([
            'title' => trim($validated['title']),
            'content' => trim($validated['content']),
            'entry_date' => $validated['entry_date'],
            'mood' => $validated['mood'] ?? null,
        ]);

        // Hapus kalimat lama dan simpan ulang daftar kalimat baru
        $journal->sentences()->delete();

        $validSentences = array_filter($validated['sentences'] ?? [], function ($item) {
            return ! empty(trim($item['target_word'] ?? '')) && ! empty(trim($item['sentence'] ?? ''));
        });

        foreach ($validSentences as $s) {
            $target = trim($s['target_word']);
            $wordId = $s['word_id'] ?? null;

            if (! $wordId) {
                $matched = Word::where('clean_word', strtolower($target))
                    ->orWhere('headword', strtolower($target))
                    ->first();
                $wordId = $matched?->id;
            }

            $journal->sentences()->create([
                'word_id' => $wordId,
                'target_word' => $target,
                'sentence' => trim($s['sentence']),
                'translation' => ! empty($s['translation']) ? trim($s['translation']) : null,
            ]);
        }

        return redirect()->route('journals.index')->with('success', 'Jurnal harian berhasil diperbarui!');
    }

    /**
     * Hapus entri jurnal.
     */
    public function destroy(Request $request, Journal $journal): RedirectResponse
    {
        if ($journal->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke jurnal ini.');
        }

        $journal->delete();

        return redirect()->route('journals.index')->with('success', 'Jurnal harian berhasil dihapus.');
    }

    /**
     * Endpoint JSON autocomplete pencarian kata dari kamus Oxford.
     */
    public function searchWords(Request $request): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $likeOperator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        $words = Word::with(['senses' => fn ($query) => $query->take(1)])
            ->where('clean_word', $likeOperator, "{$q}%")
            ->orWhere('headword', $likeOperator, "{$q}%")
            ->take(8)
            ->get()
            ->map(function ($w) {
                $firstSense = $w->senses->first();

                return [
                    'id' => $w->id,
                    'word' => $w->clean_word ?? $w->headword,
                    'ipa' => $w->ipa,
                    'cefr' => $firstSense?->cefr ?? 'B1',
                    'meaning' => $firstSense?->meaning_id ?? '',
                ];
            });

        return response()->json($words);
    }
}
