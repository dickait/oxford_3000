<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class ToeflController extends Controller
{
    /**
     * Display the TOEFL Theory Codex.
     */
    public function theory(Request $request): Response
    {
        $section = $request->query('section', 'structure');

        $dataPath = base_path('data/toefl_theory_structure.json');
        $theoryData = [];

        if (File::exists($dataPath)) {
            $jsonContent = File::get($dataPath);
            $theoryData = json_decode($jsonContent, true) ?: [];
        }

        return Inertia::render('Toefl/Theory', [
            'activeSection' => $section,
            'theory' => $theoryData,
        ]);
    }

    /**
     * Display the TOEFL Practice Engine.
     */
    public function practice(Request $request): Response
    {
        $section = $request->query('section', 'structure');

        $dataPath = base_path('data/toefl_practice_structure.json');
        $practiceData = [];

        if (File::exists($dataPath)) {
            $jsonContent = File::get($dataPath);
            $practiceData = json_decode($jsonContent, true) ?: [];
        }

        return Inertia::render('Toefl/Practice', [
            'activeSection' => $section,
            'practice' => $practiceData,
        ]);
    }
}
