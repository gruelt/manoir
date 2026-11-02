<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\GameStats;
use Inertia\Inertia;
use Inertia\Response;

/** Tableau de bord d'équilibrage (administration). Pas un modèle : hors checklist CRUD. */
class StatsController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Game::class);

        return Inertia::render('admin/Stats', ['stats' => GameStats::compute()]);
    }
}
