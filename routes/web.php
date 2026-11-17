<?php

use App\Http\Controllers\Admin\ToeflQuestionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AudioProxyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoundationController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PokedexController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ToeflController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/captcha/refresh', function () {
    return response()->json([
        'url' => captcha_src('default').'?t='.microtime(true),
    ]);
})->name('captcha.refresh');

Route::get('/sitemap.xml', function () {
    $baseUrl = url('/');
    $urls = [
        ['loc' => $baseUrl.'/', 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => $baseUrl.'/login', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => $baseUrl.'/register', 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => $baseUrl.'/dashboard', 'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => $baseUrl.'/pokedex', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => $baseUrl.'/foundations', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => $baseUrl.'/toefl/theory/structure', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => $baseUrl.'/toefl/practice/structure', 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => $baseUrl.'/learn', 'priority' => '0.9', 'changefreq' => 'daily'],
        ['loc' => $baseUrl.'/games/spell-blaster', 'priority' => '0.9', 'changefreq' => 'weekly'],
    ];

    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$u['loc']}</loc>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200)->header('Content-Type', 'application/xml');
})->name('sitemap');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pokedex', [PokedexController::class, 'index'])->name('pokedex');
    Route::get('/audio/pronounce', [AudioProxyController::class, 'pronounce'])->name('audio.pronounce');

    // Fondasi Bahasa Inggris (Mental Models & 18 Chapters)
    Route::get('/foundations', [FoundationController::class, 'index'])->name('foundations.index');

    // TOEFL ITP: Theory Codex & Practice Engine (Specific Section Routes)
    Route::get('/toefl/theory', [ToeflController::class, 'theory'])->name('toefl.theory');
    Route::get('/toefl/theory/structure', [ToeflController::class, 'theoryStructure'])->name('toefl.theory.structure');

    Route::get('/toefl/practice', [ToeflController::class, 'practice'])->name('toefl.practice');
    Route::get('/toefl/practice/structure', [ToeflController::class, 'practiceStructure'])->name('toefl.practice.structure');
    Route::get('/toefl/practice/structure/play', [ToeflController::class, 'practiceStructurePlay'])->name('toefl.practice.structure.play');
    Route::get('/toefl/practice/structure/history', [ToeflController::class, 'practiceStructureHistory'])->name('toefl.practice.structure.history');

    // TOEFL Interactive Engine & AI Drill APIs
    Route::prefix('toefl/api')->name('toefl.api.')->group(function () {
        Route::get('/questions', [ToeflController::class, 'getQuestions'])->name('questions');
        Route::post('/practice/submit', [ToeflController::class, 'submitPractice'])->name('practice.submit');
        Route::get('/practice/sessions/{id}', [ToeflController::class, 'getSessionReview'])->name('practice.session');
        Route::get('/llm/models', [ToeflController::class, 'getOllamaModels'])->name('llm.models');
        Route::post('/llm/generate-drill', [ToeflController::class, 'generateAiDrill'])->name('llm.generate');
    });

    Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
    Route::post('/learn/complete', [LearnController::class, 'complete'])->name('learn.complete');

    Route::get('/games/spell-blaster', [GameController::class, 'spellBlaster'])->name('games.spell-blaster');
    Route::get('/games/spell-blaster/words', [GameController::class, 'fetchWords'])->name('games.spell-blaster.words');
    Route::post('/games/spell-blaster/complete', [GameController::class, 'completeSession'])->name('games.spell-blaster.complete');
    Route::get('/games/sentence-scramble', [GameController::class, 'sentenceScramble'])->name('games.sentence-scramble');
    Route::post('/games/sentence-scramble/complete', [GameController::class, 'completeSentenceScramble'])->name('games.sentence-scramble.complete');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Jurnal Harian & Catatan Praktik Kosakata
    Route::get('/journals', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/journals/create', [JournalController::class, 'create'])->name('journals.create');
    Route::post('/journals', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/journals/search-words', [JournalController::class, 'searchWords'])->name('journals.search-words');
    Route::get('/journals/{journal}/edit', [JournalController::class, 'edit'])->name('journals.edit');
    Route::put('/journals/{journal}', [JournalController::class, 'update'])->name('journals.update');
    Route::delete('/journals/{journal}', [JournalController::class, 'destroy'])->name('journals.destroy');

    // Manajemen Akun & Access Control (Super Admin & Admin)
    Route::middleware(['role:super_admin,admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.status');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::get('/toefl-questions', [ToeflQuestionController::class, 'index'])->name('toefl-questions.index');
    });
});

require __DIR__.'/auth.php';
