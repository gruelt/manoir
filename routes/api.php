<?php

use App\Http\Controllers\Api\ApiCardController;
use App\Http\Controllers\Api\ApiGameActionController;
use App\Http\Controllers\Api\ApiGameController;
use App\Http\Controllers\Api\ApiGameEventController;
use App\Http\Controllers\Api\ApiGameFeedbackController;
use App\Http\Controllers\Api\ApiGamePlayerController;
use App\Http\Controllers\Api\ApiKillerCharacterController;
use App\Http\Controllers\Api\ApiLocationController;
use App\Http\Controllers\Api\ApiLocationLinkController;
use App\Http\Controllers\Api\ApiMapController;
use App\Http\Controllers\Api\ApiRoleController;
use App\Http\Controllers\Api\ApiRoleUserController;
use App\Http\Controllers\Api\ApiSurvivorCharacterController;
use Illuminate\Support\Facades\Route;

/*
 * Routes API, préfixées /api automatiquement (bootstrap/app.php).
 *
 * Authentification par session (middleware web) : le front Inertia appelle
 * ces routes sur le même domaine, avec le cookie de session et le jeton CSRF.
 * Pour des clients externes (app mobile, bots), ajouter Laravel Sanctum plus tard.
 *
 * Noms préfixés "api." pour ne pas entrer en collision avec les routes web.
 */
Route::middleware(['web', 'auth'])->name('api.')->group(function () {
    Route::apiResource('roles', ApiRoleController::class);
    Route::apiResource('role-users', ApiRoleUserController::class);

    // Catalogue du jeu
    Route::put('maps/{map}/layout', [ApiMapController::class, 'updateLayout'])->name('maps.layout.update');
    Route::post('maps/{map}/layout/validate', [ApiMapController::class, 'validateLayout'])->name('maps.layout.validate');
    Route::apiResource('maps', ApiMapController::class);
    Route::apiResource('locations', ApiLocationController::class);
    Route::apiResource('location-links', ApiLocationLinkController::class);
    Route::apiResource('killer-characters', ApiKillerCharacterController::class);
    Route::apiResource('survivor-characters', ApiSurvivorCharacterController::class);
    Route::apiResource('cards', ApiCardController::class);

    // Parties
    Route::post('games/{game}/start', [ApiGameController::class, 'start'])->name('games.start');
    Route::get('games/{game}/state', [ApiGameController::class, 'state'])->name('games.state');
    Route::post('games/{game}/actions', [ApiGameActionController::class, 'store'])
        ->middleware('throttle:120,1')
        ->name('games.actions.store');
    Route::apiResource('games', ApiGameController::class);
    Route::apiResource('game-players', ApiGamePlayerController::class);
    Route::apiResource('game-events', ApiGameEventController::class);
    Route::apiResource('game-feedbacks', ApiGameFeedbackController::class);
});
