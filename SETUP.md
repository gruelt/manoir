# Manoir — étapes 1 à 7 (socle, catalogue, moteur complet, multijoueur, contenu, finition)

Base : starter kit officiel Laravel + Vue (Laravel 13, Inertia 3, Vue 3, TypeScript, Fortify, Wayfinder).

## Ce que contient l'étape 1

| Élément              | Fichiers                                                                                                                                        |
| -------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------- |
| Rôles                | `Role`, migration `roles`, `RoleController`, `Api/ApiRoleController`, `RolePolicy`, `RoleResource`                                              |
| Attributions scopées | `RoleUser` (pivot `role_user` avec `game_id` nullable), `RoleUserController`, `Api/ApiRoleUserController`, `RoleUserPolicy`, `RoleUserResource` |
| Menu admin           | `config/admin_menu.php`, prop Inertia partagée `adminMenu` (filtrée par `viewAny`), groupe « Administration » dans `AppSidebar.vue`             |
| Pages admin          | `resources/js/pages/admin/roles/*`, `resources/js/pages/admin/role-users/*`                                                                     |
| API                  | `routes/api.php` (préfixe `/api`, noms `api.*`, session + CSRF)                                                                                 |
| Temps réel           | `laravel/reverb` dans `composer.json`, `routes/channels.php`, `configureEcho` dans `app.ts`                                                     |
| Seeders              | `RoleSeeder` (admin, content.manage, game.view, game.play, game.manage), compte admin                                                           |
| Tests                | `tests/Feature/Admin/RoleAccessTest.php`, `tests/Feature/Admin/AdminMenuTest.php`                                                               |

## Étape 2 : catalogue et éditeur de cartes

| Élément                | Fichiers                                                                                                                                   |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ |
| 6 modèles du catalogue | `Map`, `Location`, `LocationLink`, `KillerCharacter`, `SurvivorCharacter`, `Card` + migrations, factories                                  |
| Checklist par modèle   | `XController`, `Api/ApiXController`, `XPolicy`, `XResource`, `XRequest` (règles partagées web/API), routes, menu admin                     |
| Pages CRUD             | `resources/js/pages/admin/crud/{Index,Form,Show}.vue`, pilotées par la description des champs (`meta`) envoyée par chaque controller       |
| Moteur de plateau      | `app/Game/Board/Board.php` (graphe, voisins, distances, portes bloquées), `BoardValidator.php` (règles de jouabilité)                      |
| Éditeur                | `resources/js/pages/admin/maps/Editor.vue`, `MapController@editor`, `ApiMapController@updateLayout` / `@validateLayout`, `MapLayoutWriter` |
| Export / import        | `MapController@export` télécharge `database/data/maps/{code}.php` ; `MapSeeder` importe tous les fichiers de ce dossier                    |
| Manoir                 | `database/data/maps/hautes-brumes.php` : 20 lieux, 30 liaisons, 2 passages secrets                                                         |
| Tests                  | `tests/Unit/Game/BoardValidatorTest.php`, `tests/Feature/Catalog/*`                                                                        |

Droits du catalogue : rôle `admin` ou `content.manage`, **global uniquement**.
Un plateau ne s'active que s'il passe `BoardValidator` ; un plateau actif doit le rester à chaque sauvegarde (sinon le désactiver pour travailler en brouillon).

### Éditeur

- **Sélection** : glisser un lieu, cliquer une liaison ou un badge violet (passage secret), Suppr pour effacer.
- **Ajouter un lieu** : clic sur le plan ; le code est généré dans la zone du lieu sélectionné (R, B, G).
- **Relier** : choisir le type, puis cliquer deux lieux. Un passage secret I ou II remplace l'ancien.
- **Vérifier** valide sans enregistrer ; **Enregistrer** remplace lieux et liaisons en une transaction ; **Exporter** télécharge le fichier de données à versionner.

## Étape 3 : moteur de règles (boucle minimale)

PHP pur dans `app/Game/` : ni Eloquent, ni HTTP. Testable sans base de données.

```php
$engine = new GameEngine($board, seed: 'partie-42');
$state  = $engine->start($setup);
$result = $engine->handle($state, ['type' => 'survivor.move', 'survivor' => 'S1', 'to' => 'R3'], Actor::survivors());
$view   = Projector::forKiller($result->state);   // seule sortie autorisée vers un client
```

| Fichier                      | Rôle                                                                      |
| ---------------------------- | ------------------------------------------------------------------------- |
| `GameEngine.php`             | `start()`, `handle()` (n'altère jamais l'état reçu), `availableActions()` |
| `GameState.php`, `Phase.php` | état complet en tableaux (JSON tel quel), phases de la manche             |
| `Commands/*`                 | une classe par commande, refus via `IllegalAction` avec un code stable    |
| `TurnFlow.php`               | fins de tour, nouvelle manche, pioche, montée de niveau, victoire         |
| `Projection/Projector.php`   | vue du Tueur et vue des Survivants                                        |
| `Random/SeededRandom.php`    | hasard rejouable : seed de la partie + compteur stocké dans l'état        |
| `GameConfig.php`             | valeurs d'équilibrage                                                     |

Commandes : `survivor.move` (`path` ou `to`), `survivor.search`, `survivor.pass`, `survivors.end_turn`,
`killer.move`, `killer.search`, `killer.end_turn`, `encounter.choose_defender`, `encounter.roll`, `encounter.escape`.

Règles maison à valider en jeu :

- dé de défense à 6 faces `[0, 0, 1, 1, 2, 3]` (le dé du jeu d'origine n'est pas reproduit) ;
- montée de niveau du Tueur : force +1 (les capacités débloquées arrivent avec les cartes, étape 6) ;
- `survivor.pass` : action « ne rien faire », utilisée aussi par le minuteur.

Pas encore couvert (étape 5) : peur et 3e jeton, blocages posés par le Tueur, radio et sauvetage,
découverte et épuisement du deck, sortie cachée, sentir, furtivité, objets et passages secrets.

## Étape 4 : multijoueur

| Élément                 | Fichiers                                                                                                          |
| ----------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Tables                  | `games` (état JSON + version), `game_players` (camp, Survivants contrôlés, prêt), `game_events` (journal)         |
| Checklist               | `Game`, `GamePlayer`, `GameEvent` : controllers web + API, policies, resources, menu admin                        |
| Resources contextuelles | `GameLobbyResource`, `GamePlayViewResource` (héritent de `GameResource`)                                          |
| Service                 | `app/Services/GameService.php` : créer, rejoindre, choisir son camp, démarrer, agir (verrou + version), minuteur  |
| Actions                 | `POST /api/games/{id}/actions` → `Api/ApiGameActionController` (200 / 409 version périmée / 422 refus des règles) |
| Reconnexion             | `GET /api/games/{id}/state` + `GET /api/game-events?game_id=` (journal filtré par camp)                           |
| Temps réel              | `game.{id}` (présence, lobby), `game.{id}.killer` et `game.{id}.survivors` (privés, une projection par camp)      |
| Minuteur                | `ExpireTurn` (job planifié à l'échéance) + `games:expire-turns` chaque minute en filet de sécurité                |
| Pages                   | `/play` (mes parties, créer, rejoindre), `/play/{id}` (lobby puis plateau, journal, chuchotements)                |

Parcours : un joueur crée la partie (il en est l'hôte), partage le code à 6 caractères, chacun choisit
Tueur ou Survivants (S1, S2, S3 répartis entre 1 à 3 joueurs), se déclare prêt, l'hôte lance.

Pour le minuteur, la file d'attente doit tourner (`composer run dev` lance déjà un worker)
et le scheduler aussi en production (`php artisan schedule:work` ou une tâche cron).

Les chuchotements utilisent les _client events_ de Reverb (`whisper`) sur le canal des Survivants :
rien n'est stocké, et le Tueur n'est pas abonné à ce canal.

## Étape 5 : règles complètes

Manche : actions des Survivants → **découverte** (2 cartes, on en garde une) → tour du Tueur
(cartes rapides, puis 2 actions **ou** une carte spéciale, puis une carte lente s'il n'y a pas eu de rencontre) → pioche.
Rencontre : **attaque** (cartes d'attaque possibles) → défenseur → dés (+ objet de défense, + piège) → fuite.

| Règle                                                                                                             | Où                                                           |
| ----------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| Radio : +1 par manche pour l'équipe (+1 outils, +1 capacité « mechanic »), bruyante ; à 5, secours dans 5 manches | `Commands/SurvivorRepair.php`, `TurnFlow::startSurvivorTurn` |
| Découverte ; pioche vide sans secours en route = défaite                                                          | `Commands/SurvivorsDiscover.php`, `TurnFlow::startDiscover`  |
| Peur : -1 dé par jeton ; au-delà de 2, cri (bruit) et position révélée                                            | `TurnFlow::addFear`, `SurvivorRemoveFear`                    |
| Blocages : posés par carte, franchis et retirés par le Tueur, dégagés par une action (le Tueur est prévenu)       | `KillerEffect::BARRICADE`, `SurvivorRemoveBlock`             |
| Sentir une zone (oui/non), sauf capacité « unsensed »                                                             | `Commands/KillerSense.php`                                   |
| Furtivité : déplacement secret, réapparition au tour suivant avec fouille gratuite                                | `KillerEffect::SHADOW`, `TurnFlow::startKillerTurn`          |
| Objets : lumière (passages secrets), bandage, calmant, piège, pétard, arme de défense, outils, plan secret        | `ItemEffect.php`, `SurvivorUseItem`, `EncounterRoll`         |
| Pétard dans le lieu du Tueur : couvre tous les vrais bruits                                                       | `TurnFlow::endSurvivorTurn`                                  |
| Sorties : 5 clés à la sortie principale, ou plan secret à la sortie cachée                                        | `TurnFlow::checkEscape`                                      |
| Capacités : unsensed, secret_passages, deep_pockets, sprint, mechanic                                             | `Abilities.php`                                              |

Effets de cartes du Tueur (colonne `cards.effect_code`) : `haste` (rapide), `barricade` (rapide),
`dread` (lente), `ferocity` (attaque), `shadow` (spéciale). Effets d'objets : `key`, `secret_map`, `light`,
`toolkit`, `bandage`, `calm`, `trap`, `firecracker`, `defense` (`params.bonus`).
Tant que le catalogue est vide, `GameSetupBuilder` utilise des cartes génériques portant ces effets.

Règles maison (à valider en jeu) : dé de défense `[0, 0, 1, 1, 2, 3]`, montée de niveau = force +1,
secours en 5 manches, piège +2, pétard lancé dans le lieu ou un lieu voisin.

## Étape 6 : contenu original

Tout le contenu est dans `database/data/content.php` (noms, textes, équilibrages propres au projet),
importé par `ContentSeeder` (inclus dans `db:seed`, idempotent, ne supprime rien de ce qui a été ajouté dans l'admin).

| Tueur               | Force | Style                                                   | Débloqué au niveau 2              |
| ------------------- | ----- | ------------------------------------------------------- | --------------------------------- |
| Le Veilleur de nuit | 6     | poursuite, attaques puissantes (conseillé pour débuter) | Tour de clés, Rage froide         |
| La Dame grise       | 5     | furtivité et peur                                       | Lamentation, Étreinte glacée      |
| Le Taxidermiste     | 5     | portes bloquées, pistage                                | Galerie des trophées, Pas feutrés |

| Survivant                  | Capacité                               | Objet de départ   |
| -------------------------- | -------------------------------------- | ----------------- |
| Odile Ferrand, gouvernante | inventaire illimité                    | Sels de pâmoison  |
| Bastien Leroux, chauffeur  | +1 à chaque réparation                 | Chiffon et alcool |
| Capucine Aubry, médium     | invisible quand le Tueur sent une zone | Tisane de tilleul |
| Hugo Massart, coureur      | déplacement de 3 pas                   | Pétards de fête   |
| Inès Varga, archiviste     | passages secrets sans lumière          | —                 |

Fouille : 20 cartes (3 clés, 2 lumières, armes, soins, piège, pétards, objets bruyants inutiles).
Découverte : 20 cartes (2 clés, plan des souterrains, caisse à outils, soins, lanterne, 11 « rien »).

Nouveaux effets du Tueur : `stalk` (nombre de Survivants dans une zone), `howl` (peur à N pas),
`lockdown` (bloque plusieurs portes). Les cartes `unlock_level` 2+ rejoignent le deck à la montée de niveau.

Dans le lobby, chaque joueur Survivant choisit un personnage par emplacement (jamais deux fois le même),
et le joueur Tueur choisit son Tueur. Sans choix, les premiers personnages du catalogue sont pris.

## Étape 7 : finition et parties tests

| Élément | Fichiers |
| --- | --- |
| CI moteur | `.github/workflows/game-engine.yml` : tests du moteur à chaque push, non-fuite sur 5 000 parties (20 000 la nuit, variable `LEAK_GAMES`) |
| Sons | `resources/js/composables/useGameSounds.ts` : synthétisés (Web Audio), aucun fichier audio, bouton muet mémorisé |
| Animations | pions qui glissent d'un lieu à l'autre, bruit qui pulse, dés animés (`DiceRoll.vue`) ; désactivées si « réduire les animations » |
| Aide | conseil par phase dans le panneau d'actions, page `/play/rules` |
| Avis | `GameFeedback` (checklist complète) : formulaire en fin de partie, un avis par joueur et par partie |
| Statistiques | `/admin/stats` : victoires par Tueur, manches, durée, plaisir, ressenti, raisons de fin |
| Guide de bêta | `BETA.md` : organisation des sessions et pistes de réglage |

Avant le premier push : `composer lint` (formatage PHP par Pint) et `npm run check:fix` (front, déjà propre ici).
Le workflow `tests.yml` du starter kit lance aussi PHPStan, qui n'a pas pu être exécuté pendant le développement.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan reverb:install        # renseigne REVERB_APP_ID / KEY / SECRET dans .env
touch database/database.sqlite
php artisan migrate --seed
npm install
composer run dev                  # serveur, file d'attente, Vite
php artisan reverb:start          # dans un autre terminal
```

Comptes créés par le seeder (mot de passe `password`) :

- `admin@manoir.test` : rôle `admin` global, voit le menu Administration ;
- (le seeder importe aussi le manoir et tout le contenu du jeu)
- `editeur@manoir.test` : rôle `content.manage` global, voit le catalogue mais pas les rôles ;
- `joueur@manoir.test` : aucun rôle.

## Tests

```bash
php artisan test   # 13 socle + 15 catalogue + 56 moteur, plateau et contenu + 17 multijoueur et bêta
```

## Règles de droits (rappel)

- `role_user.game_id = NULL` : rôle global. Un id : rôle limité à cette partie.
- Le droit le plus large l'emporte : une ligne globale prime sur une ligne scopée.
- Chaque policy écrit sa requête sur `role_user` (pas de `hasRole()` centralisé).
- Les pages et l'API d'administration exigent `admin` **global** ; un admin scopé à une partie n'y a pas accès.
- Garde-fous : le rôle `admin` ne peut pas être supprimé, et un admin ne peut pas retirer sa propre attribution admin globale.

## Ajouter un modèle au menu admin

Ajouter une entrée dans `config/admin_menu.php` (titre, route index, icône, classe du modèle).
Si l'icône est nouvelle, l'enregistrer dans `resources/js/lib/adminIcons.ts`.
Le test `test_every_menu_entry_points_to_an_existing_route_and_policy` échoue si la route ou la policy manque.

## Production (Reverb auto-hébergé)

- Superviser `php artisan reverb:start` (Supervisor ou systemd).
- Nginx : proxy `wss://` vers `127.0.0.1:8080` (en-têtes `Upgrade` et `Connection`).
- `REVERB_HOST` / `REVERB_PORT` = hôte public (443) ; `REVERB_SERVER_HOST` / `REVERB_SERVER_PORT` = écoute locale.
- Plusieurs instances : activer le scaling de Reverb (Redis ou base de données).

## Après la bêta

Pistes listées dans le dossier d'architecture : bots pour compléter une table, variantes de règles,
second plateau (avec l'éditeur), et un nom définitif pour le jeu.
