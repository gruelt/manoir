<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Action refusée par les règles du jeu : 422 avec un code stable pour le front.
        $exceptions->render(fn (App\Game\IllegalAction $e, Request $request) => $request->expectsJson()
            ? response()->json(['message' => $e->getMessage(), 'reason' => $e->reason], 422)
            : null);

        // Version périmée : le client recharge l'état puis rejoue son action.
        $exceptions->render(fn (App\Exceptions\StaleGameVersion $e, Request $request) => response()->json([
            'message' => $e->getMessage(),
            'reason' => 'stale_version',
            'version' => $e->current,
        ], 409));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
