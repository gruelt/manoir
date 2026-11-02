<?php

/*
 * Contenu original du jeu « Manoir des Hautes-Brumes » (titre de travail).
 *
 * Tous les noms, textes et équilibrages sont propres au projet. Les mécaniques sont
 * portées par les codes d'effet du moteur (app/Game/Effects/KillerEffect.php,
 * app/Game/ItemEffect.php, app/Game/Abilities.php).
 *
 * Lu par ContentSeeder ; validé par tests/Unit/Game/ContentTest.php.
 *
 * Cartes : [code, nom, texte, effet, vitesse, coût, paramètres, exemplaires, niveau de déblocage]
 * Objets : [code, nom, texte, effet, bruyant, permanent, paramètres, exemplaires]
 */

return [
    // ================================================================== Tueurs
    'killers' => [
        [
            'code' => 'veilleur',
            'name' => 'Le Veilleur de nuit',
            'description' => 'Ancien gardien du domaine, il fait encore sa ronde chaque nuit, lanterne éteinte à la main. Lent à comprendre, terrible une fois au contact. Conseillé pour une première partie.',
            'base_strength' => 6,
            'stealth_steps' => null,
            'levels' => [
                ['level' => 1, 'description' => 'Force 6. Deck tourné vers la poursuite et le combat.'],
                ['level' => 2, 'description' => 'Ajoute « Tour de clés » et « Rage froide » au deck.'],
                ['level' => 3, 'description' => 'Force +1 à chaque nouveau niveau.'],
            ],
            'cards' => [
                ['veilleur.pas-lourds', 'Pas lourds', 'Le parquet gémit sous ses bottes. Gagne une action ce tour-ci.', 'haste', 'fast', 0, ['actions' => 1], 3, null],
                ['veilleur.porte-clouee', 'Porte clouée', 'Trois clous, un coup de marteau. Bloque une porte de ton lieu.', 'barricade', 'fast', 0, [], 2, null],
                ['veilleur.coup-de-lanterne', 'Coup de lanterne', 'Joue au début d\'une attaque : +2 en force pour cette rencontre.', 'ferocity', 'attack', 1, ['strength' => 2], 3, null],
                ['veilleur.appel-du-gardien', 'Appel du gardien', 'Sa voix roule dans les couloirs. Chaque Survivant à 2 pas ou moins gagne 1 peur.', 'howl', 'slow', 2, ['range' => 2], 2, null],
                ['veilleur.tour-de-cles', 'Tour de clés', 'Il verrouille tout derrière lui. Bloque jusqu\'à 2 portes de ton lieu.', 'lockdown', 'fast', 1, ['doors' => 2], 1, 2],
                ['veilleur.rage-froide', 'Rage froide', 'Joue au début d\'une attaque : +3 en force pour cette rencontre.', 'ferocity', 'attack', 2, ['strength' => 3], 1, 2],
            ],
        ],
        [
            'code' => 'dame-grise',
            'name' => 'La Dame grise',
            'description' => 'Une silhouette en robe de deuil que personne n\'a jamais vue entrer. Elle traverse les murs et sème la terreur avant de frapper.',
            'base_strength' => 5,
            'stealth_steps' => 3,
            'levels' => [
                ['level' => 1, 'description' => 'Force 5. Furtivité et peur.'],
                ['level' => 2, 'description' => 'Ajoute « Lamentation » et « Étreinte glacée » au deck.'],
                ['level' => 3, 'description' => 'Force +1 à chaque nouveau niveau.'],
            ],
            'cards' => [
                ['dame-grise.traversee', 'Traversée des murs', 'Remplace tes actions : déplace-toi en secret de 3 pas au plus. Tu réapparais au début de ton prochain tour et fouilles gratuitement.', 'shadow', 'special', 1, ['steps' => 3], 3, null],
                ['dame-grise.murmures', 'Murmures', 'Des voix sans corps. Chaque Survivant de ta zone de couleur gagne 1 peur.', 'dread', 'slow', 1, [], 3, null],
                ['dame-grise.souffle-froid', 'Souffle froid', 'Les bougies vacillent sur son passage. Gagne une action ce tour-ci.', 'haste', 'fast', 0, ['actions' => 1], 2, null],
                ['dame-grise.presence', 'Présence', 'Choisis une zone de couleur : apprends combien de Survivants s\'y trouvent.', 'stalk', 'fast', 1, [], 2, null],
                ['dame-grise.lamentation', 'Lamentation', 'Un cri qui glace le sang. Chaque Survivant à 3 pas ou moins gagne 1 peur.', 'howl', 'slow', 2, ['range' => 3], 1, 2],
                ['dame-grise.etreinte', 'Étreinte glacée', 'Joue au début d\'une attaque : +2 en force pour cette rencontre.', 'ferocity', 'attack', 1, ['strength' => 2], 1, 2],
            ],
        ],
        [
            'code' => 'taxidermiste',
            'name' => 'Le Taxidermiste',
            'description' => 'Collectionneur méticuleux, il connaît chaque porte du manoir et ferme les issues une à une. Il ne court pas : il attend que la proie vienne à lui.',
            'base_strength' => 5,
            'stealth_steps' => null,
            'levels' => [
                ['level' => 1, 'description' => 'Force 5. Contrôle des portes et pistage.'],
                ['level' => 2, 'description' => 'Ajoute « Galerie des trophées » et « Pas feutrés » au deck.'],
                ['level' => 3, 'description' => 'Force +1 à chaque nouveau niveau.'],
            ],
            'cards' => [
                ['taxidermiste.clous', 'Clous et planches', 'Bloque une porte de ton lieu.', 'barricade', 'fast', 0, [], 3, null],
                ['taxidermiste.verrouillage', 'Verrouillage', 'Bloque jusqu\'à 2 portes de ton lieu.', 'lockdown', 'fast', 1, ['doors' => 2], 2, null],
                ['taxidermiste.formol', 'Odeur de formol', 'Choisis une zone de couleur : apprends combien de Survivants s\'y trouvent.', 'stalk', 'fast', 1, [], 2, null],
                ['taxidermiste.regard-de-verre', 'Regard de verre', 'Des centaines d\'yeux empaillés vous fixent. Chaque Survivant de ta zone gagne 1 peur.', 'dread', 'slow', 1, [], 2, null],
                ['taxidermiste.scalpel', 'Scalpel', 'Joue au début d\'une attaque : +2 en force pour cette rencontre.', 'ferocity', 'attack', 1, ['strength' => 2], 2, null],
                ['taxidermiste.trophees', 'Galerie des trophées', 'Chaque Survivant à 2 pas ou moins gagne 1 peur.', 'howl', 'slow', 2, ['range' => 2], 1, 2],
                ['taxidermiste.pas-feutres', 'Pas feutrés', 'Gagne deux actions ce tour-ci.', 'haste', 'fast', 1, ['actions' => 2], 1, 2],
            ],
        ],
    ],

    // ================================================================== Survivants
    'survivors' => [
        [
            'code' => 'odile',
            'name' => 'Odile Ferrand',
            'description' => 'Gouvernante du manoir depuis trente ans. Elle connaît chaque placard et n\'a jamais rien jeté.',
            'ability_code' => 'deep_pockets',
            'ability_description' => 'Tablier à poches : inventaire illimité.',
            'starting_items' => ['start.trousseau-de-sels'],
        ],
        [
            'code' => 'bastien',
            'name' => 'Bastien Leroux',
            'description' => 'Chauffeur de la famille, mains toujours noires de cambouis. La panne de voiture, c\'est lui.',
            'ability_code' => 'mechanic',
            'ability_description' => 'Mécanicien : chaque réparation de la radio compte un point de plus.',
            'starting_items' => ['start.chiffon-et-alcool'],
        ],
        [
            'code' => 'capucine',
            'name' => 'Capucine Aubry',
            'description' => 'Médium de salon invitée pour la soirée. Elle sait se faire oublier, même des morts.',
            'ability_code' => 'unsensed',
            'ability_description' => 'Discrète : le Tueur ne la perçoit jamais quand il sent une zone.',
            'starting_items' => ['start.tisane-de-tilleul'],
        ],
        [
            'code' => 'hugo',
            'name' => 'Hugo Massart',
            'description' => 'Neveu du maître de maison, coureur de cross. Il ne tient pas en place.',
            'ability_code' => 'sprint',
            'ability_description' => 'Sprint : se déplace de 3 pas au lieu de 2.',
            'starting_items' => ['start.petards-de-fete'],
        ],
        [
            'code' => 'ines',
            'name' => 'Inès Varga',
            'description' => 'Archiviste venue cataloguer la bibliothèque. Elle a lu les plans d\'origine du manoir.',
            'ability_code' => 'secret_passages',
            'ability_description' => 'Plans d\'origine : emprunte les passages secrets sans lumière.',
            'starting_items' => [],
        ],
    ],

    // ================================================================== Objets
    'items' => [
        // Fouille (deck "search")
        'search' => [
            ['search.cle-cave', 'Clé de la cave', 'Une des clés du portail. Va au porte-clés.', 'key', false, false, [], 1],
            ['search.cle-aile-est', 'Clé de l\'aile est', 'Une des clés du portail. Va au porte-clés.', 'key', false, false, [], 1],
            ['search.cle-portail', 'Clé du portail', 'Une des clés du portail. Va au porte-clés.', 'key', false, false, [], 1],
            ['search.lampe-tempete', 'Lampe tempête', 'Permanente. Permet d\'emprunter les passages secrets.', 'light', false, true, [], 1],
            ['search.bougeoir', 'Bougeoir', 'Permanent. Permet d\'emprunter les passages secrets.', 'light', false, true, [], 1],
            ['search.trousse', 'Trousse de secours', 'Action : un Survivant de ton lieu récupère 1 PV.', 'bandage', false, false, [], 2],
            ['search.piege-a-loup', 'Piège à loup rouillé', 'Action : pose un piège dans ton lieu. +2 au prochain lancer de défense ici.', 'trap', true, false, [], 1],
            ['search.petards', 'Boîte de pétards', 'Action : bruit dans ton lieu ou un lieu voisin. Dans le lieu du Tueur, couvre tous les autres bruits.', 'firecracker', true, false, [], 2],
            ['search.tisonnier', 'Tisonnier', 'En défense : +2 au total. Défaussé après usage.', 'defense', false, false, ['bonus' => 2], 1],
            ['search.canne-epee', 'Canne-épée', 'En défense : +3 au total. Défaussée après usage.', 'defense', true, false, ['bonus' => 3], 1],
            ['search.chandelier', 'Chandelier en bronze', 'Permanent. En défense : +1 au total.', 'defense', false, true, ['bonus' => 1], 1],
            ['search.sels', 'Flacon de sels', 'Action : un Survivant de ton lieu perd toute sa peur.', 'calm', false, false, [], 1],
            ['search.vaisselle', 'Vaisselle fêlée', 'Rien d\'utile, et ça s\'entend.', null, true, false, [], 2],
            ['search.boite-a-musique', 'Boîte à musique', 'Elle se remonte toute seule. Rien d\'utile, et ça s\'entend.', null, true, false, [], 1],
            ['search.journaux', 'Vieux journaux', 'Des faits divers inquiétants. Rien d\'utile.', null, false, false, [], 3],
        ],

        // Découverte (deck "discover")
        'discover' => [
            ['discover.cle-rouillee', 'Clé rouillée', 'Une des clés du portail. Va au porte-clés.', 'key', false, false, [], 1],
            ['discover.passe-partout', 'Passe-partout', 'Une des clés du portail. Va au porte-clés.', 'key', false, false, [], 1],
            ['discover.plan-souterrains', 'Plan des souterrains', 'Révèle le chemin de la sortie cachée : l\'équipe peut s\'enfuir par là.', 'secret_map', false, true, [], 1],
            ['discover.caisse-a-outils', 'Caisse à outils', 'Permanente. +1 à chaque réparation de la radio.', 'toolkit', false, true, [], 1],
            ['discover.bandes-de-lin', 'Bandes de lin', 'Action : un Survivant de ton lieu récupère 1 PV.', 'bandage', false, false, [], 1],
            ['discover.camomille', 'Tisane de camomille', 'Action : un Survivant de ton lieu perd toute sa peur.', 'calm', false, false, [], 2],
            ['discover.canne-ferree', 'Canne ferrée', 'En défense : +1 au total. Défaussée après usage.', 'defense', false, false, ['bonus' => 1], 1],
            ['discover.lanterne-sourde', 'Lanterne sourde', 'Permanente. Permet d\'emprunter les passages secrets.', 'light', false, true, [], 1],
            ['discover.poussiere', 'Poussière et toiles d\'araignée', 'Rien, sinon des frissons.', null, false, false, [], 11],
        ],

        // Objets de départ des personnages (hors decks)
        'start' => [
            ['start.trousseau-de-sels', 'Sels de pâmoison', 'Action : un Survivant de ton lieu perd toute sa peur.', 'calm', false, false, [], 1],
            ['start.chiffon-et-alcool', 'Chiffon et alcool', 'Action : un Survivant de ton lieu récupère 1 PV.', 'bandage', false, false, [], 1],
            ['start.tisane-de-tilleul', 'Tisane de tilleul', 'Action : un Survivant de ton lieu perd toute sa peur.', 'calm', false, false, [], 1],
            ['start.petards-de-fete', 'Pétards de fête', 'Action : bruit dans ton lieu ou un lieu voisin. Dans le lieu du Tueur, couvre tous les autres bruits.', 'firecracker', true, false, [], 1],
        ],
    ],
];
