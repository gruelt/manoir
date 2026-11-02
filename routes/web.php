<?php

use App\Http\Controllers\CardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\GameEventController;
use App\Http\Controllers\GameFeedbackController;
use App\Http\Controllers\GamePlayerController;
use App\Http\Controllers\KillerCharacterController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LocationLinkController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\RoleUserController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\SurvivorCharacterController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

    // Jouer : mes parties, créer, lobby et plateau (les actions passent par l'API).
    Route::get('play', [PlayController::class, 'index'])->name('play.index');
    Route::post('play', [PlayController::class, 'store'])->name('play.store');
    Route::get('play/rules', [PlayController::class, 'rules'])->name('play.rules');
    Route::get('play/{game}', [PlayController::class, 'show'])->name('play.show');

    // Administration : chaque controller appelle sa policy.
    Route::prefix('admin')->group(function () {
        Route::resource('roles', RoleController::class);
        Route::resource('role-users', RoleUserController::class);

        // Catalogue du jeu
        Route::get('maps/{map}/editor', [MapController::class, 'editor'])->name('maps.editor');
        Route::get('maps/{map}/export', [MapController::class, 'export'])->name('maps.export');
        Route::resource('maps', MapController::class);
        Route::resource('locations', LocationController::class);
        Route::resource('location-links', LocationLinkController::class);
        Route::resource('killer-characters', KillerCharacterController::class);
        Route::resource('survivor-characters', SurvivorCharacterController::class);
        Route::resource('cards', CardController::class);

        // Parties
        Route::resource('games', GameController::class);
        Route::resource('game-players', GamePlayerController::class);
        Route::resource('game-events', GameEventController::class);
        Route::resource('game-feedbacks', GameFeedbackController::class);
        Route::get('stats', [StatsController::class, 'index'])->name('stats.index');
    });
});

require __DIR__.'/settings.php';
