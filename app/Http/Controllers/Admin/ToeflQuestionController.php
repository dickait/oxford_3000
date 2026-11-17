<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToeflQuestion;
use App\Models\ToeflSkill;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class ToeflQuestionController extends Controller
{
    /**
     * Tampilkan dashboard distribusi jumlah soal TOEFL Structure per MOD.
     */
    public function index(): Response
    {
        $clusterTitles = $this->loadClusterTitles();

        $skills = ToeflSkill::where('section', 'structure')
            ->withCount([
                'questions as total_questions',
                'questions as part_a_count' => fn ($q) => $q->where('type', 'part_a'),
                'questions as part_b_count' => fn ($q) => $q->where('type', 'part_b'),
                'questions as ai_generated_count' => fn ($q) => $q->where('is_ai_generated', true),
            ])
            ->orderBy('sort_order', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (ToeflSkill $skill) {
                $total = (int) $skill->total_questions;
                $partA = (int) $skill->part_a_count;
                $partB = (int) $skill->part_b_count;
                $aiCount = (int) $skill->ai_generated_count;

                return [
                    'id' => $skill->id,
                    'cluster_id' => (int) $skill->cluster_id,
                    'module_code' => $skill->module_code,
                    'title' => $skill->title,
                    'subtitle' => $skill->subtitle,
                    'total_questions' => $total,
                    'part_a_count' => $partA,
                    'part_b_count' => $partB,
                    'ai_generated_count' => $aiCount,
                    'manual_count' => max(0, $total - $aiCount),
                ];
            });

        $clusters = $skills
            ->groupBy('cluster_id')
            ->map(function ($items, $clusterId) use ($clusterTitles) {
                $id = (int) $clusterId;
                $total = $items->sum('total_questions');
                $partA = $items->sum('part_a_count');
                $partB = $items->sum('part_b_count');

                return [
                    'cluster_id' => $id,
                    'code' => "MOD-{$id}",
                    'title' => $clusterTitles[$id] ?? "Klaster {$id}",
                    'total_questions' => $total,
                    'part_a_count' => $partA,
                    'part_b_count' => $partB,
                    'subpoint_count' => $items->count(),
                    'empty_subpoints' => $items->where('total_questions', 0)->count(),
                    'modules' => $items->values()->all(),
                ];
            })
            ->sortBy('cluster_id')
            ->values()
            ->all();

        $unassignedCount = ToeflQuestion::where('section', 'structure')
            ->whereNull('skill_id')
            ->count();

        $totalQuestions = $skills->sum('total_questions') + $unassignedCount;
        $totalPartA = $skills->sum('part_a_count');
        $totalPartB = $skills->sum('part_b_count');
        $emptySubpoints = $skills->where('total_questions', 0)->count();
        $lowSubpoints = $skills->filter(fn ($s) => $s['total_questions'] > 0 && $s['total_questions'] < 15)->count();

        return Inertia::render('Admin/ToeflQuestions/Index', [
            'summary' => [
                'total_questions' => $totalQuestions,
                'total_part_a' => $totalPartA,
                'total_part_b' => $totalPartB,
                'total_clusters' => count($clusters),
                'total_subpoints' => $skills->count(),
                'empty_subpoints' => $emptySubpoints,
                'low_subpoints' => $lowSubpoints,
                'unassigned_count' => $unassignedCount,
            ],
            'clusters' => $clusters,
        ]);
    }

    /**
     * Ambil judul klaster dari data/toefl_theory_structure.json jika tersedia.
     *
     * @return array<int, string>
     */
    private function loadClusterTitles(): array
    {
        $path = base_path('data/toefl_theory_structure.json');
        if (! File::exists($path)) {
            return [];
        }

        $decoded = json_decode((string) File::get($path), true);
        if (! is_array($decoded) || ! isset($decoded['clusters']) || ! is_array($decoded['clusters'])) {
            return [];
        }

        $titles = [];
        foreach ($decoded['clusters'] as $cluster) {
            if (isset($cluster['id'], $cluster['title'])) {
                $titles[(int) $cluster['id']] = (string) $cluster['title'];
            }
        }

        return $titles;
    }
}

