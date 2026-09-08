<?php

namespace App\Http\Controllers;

use App\Models\Word;
use App\Models\WordSense;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PokedexController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->input('search', ''));
        $cefr = $request->input('cefr');
        $pos = $request->input('pos');
        $status = $request->input('status');

        $query = Word::query()->with(['senses.progress' => function ($q) use ($user) {
            $q->where('user_id', $user->id);
        }]);

        // Filter search term
        if ($search !== '') {
            $likeOperator = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';
            $query->where(function ($q) use ($search, $likeOperator) {
                $q->where('clean_word', $likeOperator, "%{$search}%")
                    ->orWhere('headword', $likeOperator, "%{$search}%")
                    ->orWhereHas('senses', function ($sq) use ($search, $likeOperator) {
                        $sq->where('meaning_id', $likeOperator, "%{$search}%");
                    });
            });
        }

        // Filter CEFR level
        if ($cefr && in_array($cefr, ['A1', 'A2', 'B1', 'B2', 'C1'])) {
            $query->whereHas('senses', function ($q) use ($cefr) {
                $q->where('cefr', $cefr);
            });
        }

        // Filter Part of Speech (POS)
        if ($pos) {
            $posMap = [
                'noun' => ['noun'],
                'verb' => ['verb', 'modal verb', 'modal'],
                'adjective' => ['adjective', 'adj'],
                'adverb' => ['adverb'],
                'pronoun' => ['pronoun'],
                'preposition' => ['preposition', 'prep'],
                'conjunction' => ['conjunction'],
                'determiner' => ['determiner', 'indefinite article'],
                'number' => ['number', 'numeral'],
                'exclamation' => ['exclamation', 'interjection'],
            ];

            if (isset($posMap[$pos])) {
                $query->whereHas('senses', function ($q) use ($posMap, $pos) {
                    $q->whereIn('pos', $posMap[$pos]);
                });
            }
        }

        // Filter user progress status
        if ($status === 'mastered') {
            $query->whereHas('senses.progress', function ($q) use ($user) {
                $q->where('user_id', $user->id)->where('status', 'mastered');
            });
        } elseif ($status === 'learning') {
            $query->whereHas('senses.progress', function ($q) use ($user) {
                $q->where('user_id', $user->id)->where('status', 'learning');
            });
        } elseif ($status === 'unseen') {
            $query->whereDoesntHave('senses.progress', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            });
        }

        $words = $query->orderBy('id')->paginate(24)->withQueryString();

        return Inertia::render('Pokedex/Index', [
            'words' => $words,
            'filters' => [
                'search' => $search,
                'cefr' => $cefr,
                'pos' => $pos,
                'status' => $status,
            ],
            'summary' => fn () => (function () use ($user) {
                $totalWords = Word::count();
                $totalMastered = Word::whereHas('senses.progress', function ($q) use ($user) {
                    $q->where('user_id', $user->id)->where('status', 'mastered');
                })->count();
                $totalLearning = Word::whereHas('senses.progress', function ($q) use ($user) {
                    $q->where('user_id', $user->id)->where('status', 'learning');
                })->count();

                return [
                    'totalWords' => $totalWords,
                    'masteredWords' => $totalMastered,
                    'learningWords' => $totalLearning,
                    'unseenWords' => max(0, $totalWords - $totalMastered - $totalLearning),
                ];
            })(),
        ]);
    }
}
