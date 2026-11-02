<?php

use App\Models\Card;
use App\Models\Game;
use App\Models\GameEvent;
use App\Models\GameFeedback;
use App\Models\GamePlayer;
use App\Models\KillerCharacter;
use App\Models\Location;
use App\Models\LocationLink;
use App\Models\Map;
use App\Models\Role;
use App\Models\RoleUser;
use App\Models\SurvivorCharacter;

/*
|--------------------------------------------------------------------------
| Menu d'administration (sidebar)
|--------------------------------------------------------------------------
|
| Une entrée par modèle disposant d'une policy et d'une resource.
| Chaque nouveau modèle créé selon les conventions du projet est ajouté ici.
| L'entrée n'est affichée que si l'utilisateur passe la policy viewAny du modèle.
|
| - title : libellé affiché
| - route : nom de la route index du controller web
| - icon  : nom d'icône Lucide (voir resources/js/lib/adminIcons.ts)
| - model : classe du modèle (sert au contrôle viewAny)
|
*/

return [
    [
        'title' => 'Rôles',
        'route' => 'roles.index',
        'icon' => 'shield',
        'model' => Role::class,
    ],
    [
        'title' => 'Attributions de rôles',
        'route' => 'role-users.index',
        'icon' => 'user-cog',
        'model' => RoleUser::class,
    ],
    [
        'title' => 'Plateaux',
        'route' => 'maps.index',
        'icon' => 'map',
        'model' => Map::class,
    ],
    [
        'title' => 'Lieux',
        'route' => 'locations.index',
        'icon' => 'map-pin',
        'model' => Location::class,
    ],
    [
        'title' => 'Liaisons',
        'route' => 'location-links.index',
        'icon' => 'waypoints',
        'model' => LocationLink::class,
    ],
    [
        'title' => 'Tueurs',
        'route' => 'killer-characters.index',
        'icon' => 'skull',
        'model' => KillerCharacter::class,
    ],
    [
        'title' => 'Survivants',
        'route' => 'survivor-characters.index',
        'icon' => 'users',
        'model' => SurvivorCharacter::class,
    ],
    [
        'title' => 'Cartes',
        'route' => 'cards.index',
        'icon' => 'layers',
        'model' => Card::class,
    ],
    [
        'title' => 'Parties',
        'route' => 'games.index',
        'icon' => 'swords',
        'model' => Game::class,
    ],
    [
        'title' => 'Joueurs des parties',
        'route' => 'game-players.index',
        'icon' => 'users',
        'model' => GamePlayer::class,
    ],
    [
        'title' => 'Journal des parties',
        'route' => 'game-events.index',
        'icon' => 'scroll-text',
        'model' => GameEvent::class,
    ],
    [
        'title' => 'Avis des joueurs',
        'route' => 'game-feedbacks.index',
        'icon' => 'message-square',
        'model' => GameFeedback::class,
    ],
    [
        // Pas un modèle : tableau d'équilibrage, visible si l'on peut lister les parties.
        'title' => 'Statistiques',
        'route' => 'stats.index',
        'icon' => 'chart',
        'model' => Game::class,
    ],
];
