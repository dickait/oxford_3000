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

    // Vocab Adventure: Tower of Words Routes
    Route::get('/tower', [\App\Http\Controllers\TowerMapController::class, 'index'])->name('tower.index');
    Route::get('/tower/city', [\App\Http\Controllers\TowerMapController::class, 'city'])->name('tower.city');
    Route::get('/tower/floor/{floor}', [\App\Http\Controllers\TowerMapController::class, 'floorMap'])->name('tower.floor');
    Route::post('/tower/city/buy-item', [\App\Http\Controllers\TowerMapController::class, 'buyItem'])->name('tower.city.buy-item');
    Route::post('/tower/city/upgrade-stat', [\App\Http\Controllers\TowerMapController::class, 'upgradeStat'])->name('tower.city.upgrade-stat');
    Route::post('/tower/city/activate-revenge', [\App\Http\Controllers\TowerMapController::class, 'activateRevenge'])->name('tower.city.activate-revenge');
    Route::post('/tower/campfire/rest', [\App\Http\Controllers\TowerMapController::class, 'campfireRest'])->name('tower.campfire.rest');
    Route::post('/tower/campfire/study', [\App\Http\Controllers\TowerMapController::class, 'campfireStudy'])->name('tower.campfire.study');
    Route::post('/tower/chest/open', [\App\Http\Controllers\TowerMapController::class, 'openChest'])->name('tower.chest.open');

    Route::get('/tower/arena', [\App\Http\Controllers\TowerCombatController::class, 'arena'])->name('tower.arena');
    Route::post('/tower/encounter/start', [\App\Http\Controllers\TowerCombatController::class, 'startEncounter'])->name('tower.encounter.start');
    Route::post('/tower/encounter/submit-spell', [\App\Http\Controllers\TowerCombatController::class, 'submitSpell'])->name('tower.submit-spell');
    Route::post('/tower/encounter/enemy-attack', [\App\Http\Controllers\TowerCombatController::class, 'enemyAttack'])->name('tower.enemy-attack');
    Route::post('/tower/encounter/guard', [\App\Http\Controllers\TowerCombatController::class, 'guard'])->name('tower.guard');
    Route::post('/tower/encounter/use-item', [\App\Http\Controllers\TowerCombatController::class, 'useItem'])->name('tower.use-item');
    Route::post('/tower/encounter/retreat', [\App\Http\Controllers\TowerCombatController::class, 'retreat'])->name('tower.retreat');
    Route::post('/tower/encounter/claim-victory', [\App\Http\Controllers\TowerCombatController::class, 'claimVictory'])->name('tower.claim-victory');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
