# Parties tests (bêta)

Objectif : savoir si le jeu est **amusant**, **compréhensible** et **équilibré**, avec de vrais joueurs.
Les parties jouées au hasard par les tests ne disent rien de l'équilibre.

## Organisation

1. Déployer l'application (Reverb, file d'attente et scheduler actifs : voir SETUP.md).
2. Prévoir 4 à 6 sessions de 4 joueurs, en tournant les rôles : chacun joue au moins une fois le Tueur.
3. Faire jouer chaque Tueur au moins 6 fois avant de conclure (le Veilleur de nuit d'abord, pour apprendre).
4. Minuteur conseillé : 90 secondes par phase.
5. À la fin de chaque partie, chaque joueur remplit l'avis (plaisir, équilibre, commentaire).

## Lire les résultats

Administration → **Statistiques** : taux de victoire du Tueur, manches, durée, plaisir et ressenti, par Tueur.
Administration → **Avis des joueurs** : commentaires détaillés.
Administration → **Journal des parties** : rejouer mentalement une partie litigieuse.

| Constat                                 | Piste de réglage (sans toucher au code)                                          |
| --------------------------------------- | -------------------------------------------------------------------------------- |
| Un Tueur gagne plus de 60 % des parties | baisser `base_strength`, retirer un exemplaire de ses cartes d'attaque           |
| Un Tueur gagne moins de 40 %            | augmenter `base_strength` ou ajouter une carte rapide                            |
| Les parties durent trop                 | moins de cartes « Poussière » dans la découverte, secours en 4 manches           |
| Personne ne répare la radio             | radio plus centrale dans l'éditeur de cartes, ou caisse à outils dans la fouille |
| La peur ne joue aucun rôle              | une carte « Effroi » ou « Cri » de plus dans chaque deck                         |
| Les Survivants meurent sans comprendre  | relire les conseils en jeu et la page Règles avec eux                            |

Les forces, decks et objets se modifient dans `database/data/content.php` (puis `php artisan db:seed --class=ContentSeeder`)
ou directement dans l'administration (Tueurs, Survivants, Cartes). Les paramètres de règles
(dés, secours, piège…) sont dans `app/Game/GameConfig.php`.

## Questions à poser après chaque session

- À quel moment avez-vous eu peur ? Le moment le plus tendu ?
- Une règle a-t-elle surpris ou semblé injuste ?
- Côté Tueur : aviez-vous assez d'indices pour traquer, ou trop ?
- Côté Survivants : le chuchotement suffisait-il pour s'organiser ?
