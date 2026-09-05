<?php

use App\Http\Controllers\AudioProxyController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PokedexController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pokedex', [PokedexController::class, 'index'])->name('pokedex');
    Route::get('/audio/pronounce', [AudioProxyController::class, 'pronounce'])->name('audio.pronounce');

    Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
    Route::post('/learn/complete', [LearnController::class, 'complete'])->name('learn.complete');

    Route::get('/games/spell-blaster', [GameController::class, 'spellBlaster'])->name('games.spell-blaster');
    Route::get('/games/spell-blaster/words', [GameController::class, 'fetchWords'])->name('games.spell-blaster.words');
    Route::post('/games/spell-blaster/complete', [GameController::class, 'completeSession'])->name('games.spell-blaster.complete');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
