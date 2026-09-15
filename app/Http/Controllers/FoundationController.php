<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;

class FoundationController extends Controller
{
    /**
     * Display the English Foundations Handbook (18 Essential Chapters).
     */
    public function index(Request $request): Response
    {
        $dataPath = base_path('data/english_foundations.json');

        $stages = [];
        $chapters = [];

        if (File::exists($dataPath)) {
            $jsonContent = File::get($dataPath);
            $data = json_decode($jsonContent, true) ?: [];
            $stages = $data['stages'] ?? [];
            $chapters = $data['chapters'] ?? [];
        }

        return Inertia::render('Foundation/Index', [
            'stages' => $stages,
            'chapters' => $chapters,
        ]);
    }
}
