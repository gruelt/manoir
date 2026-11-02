<?php

/*
 * Manoir des Hautes-Brumes : plateau original de 20 lieux.
 *
 * Aile ouest (rouge) : entrée, salons et chapelle.
 * Corps central (bleu) : réception, collections et observatoire (radio).
 * Communs (vert) : cuisines, sous-sols, écurie et serre (sortie cachée).
 *
 * Passages secrets : I = Bibliothèque ↔ Cave à vin, II = Fumoir ↔ Chaufferie.
 * Format lu par MapSeeder ; exportable depuis l'éditeur.
 */

return [
    'map' => [
        'code' => 'hautes-brumes',
        'name' => 'Manoir des Hautes-Brumes',
        'description' => 'Une demeure isolée sur la lande, coupée du monde par la tempête.',
        'width' => 1000,
        'height' => 680,
        'active' => true,
    ],

    'locations' => [
        // Aile ouest (rouge)
        ['code' => 'R1', 'name' => 'Porche d\'entrée',          'zone' => 'red',   'is_item_location' => false, 'is_radio' => false, 'exit_type' => 'main',   'x' => 110, 'y' => 580],
        ['code' => 'R2', 'name' => 'Vestibule',                 'zone' => 'red',   'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 110, 'y' => 420],
        ['code' => 'R3', 'name' => 'Fumoir',                    'zone' => 'red',   'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 110, 'y' => 250],
        ['code' => 'R4', 'name' => 'Bibliothèque',              'zone' => 'red',   'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 270, 'y' => 100],
        ['code' => 'R5', 'name' => 'Escalier de service',       'zone' => 'red',   'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 270, 'y' => 420],
        ['code' => 'R6', 'name' => 'Chapelle',                  'zone' => 'red',   'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 270, 'y' => 580],

        // Corps central (bleu)
        ['code' => 'B1', 'name' => 'Galerie des portraits',     'zone' => 'blue',  'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 430, 'y' => 420],
        ['code' => 'B2', 'name' => 'Salle de bal',              'zone' => 'blue',  'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 430, 'y' => 250],
        ['code' => 'B3', 'name' => 'Salon de musique',          'zone' => 'blue',  'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 590, 'y' => 100],
        ['code' => 'B4', 'name' => 'Cabinet de curiosités',     'zone' => 'blue',  'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 590, 'y' => 420],
        ['code' => 'B5', 'name' => 'Observatoire',              'zone' => 'blue',  'is_item_location' => false, 'is_radio' => true,  'exit_type' => null,     'x' => 430, 'y' => 100],
        ['code' => 'B6', 'name' => 'Couloir des domestiques',   'zone' => 'blue',  'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 590, 'y' => 580],
        ['code' => 'B7', 'name' => 'Lingerie',                  'zone' => 'blue',  'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 430, 'y' => 580],

        // Communs (vert)
        ['code' => 'G1', 'name' => 'Cuisine',                   'zone' => 'green', 'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 750, 'y' => 580],
        ['code' => 'G2', 'name' => 'Office',                    'zone' => 'green', 'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 750, 'y' => 420],
        ['code' => 'G3', 'name' => 'Cave à vin',                'zone' => 'green', 'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 900, 'y' => 580],
        ['code' => 'G4', 'name' => 'Chaufferie',                'zone' => 'green', 'is_item_location' => false, 'is_radio' => false, 'exit_type' => null,     'x' => 900, 'y' => 420],
        ['code' => 'G5', 'name' => 'Écurie',                    'zone' => 'green', 'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 900, 'y' => 250],
        ['code' => 'G6', 'name' => 'Serre effondrée',           'zone' => 'green', 'is_item_location' => false, 'is_radio' => false, 'exit_type' => 'hidden', 'x' => 900, 'y' => 100],
        ['code' => 'G7', 'name' => 'Potager',                   'zone' => 'green', 'is_item_location' => true,  'is_radio' => false, 'exit_type' => null,     'x' => 750, 'y' => 250],
    ],

    'links' => [
        // Aile ouest
        ['from' => 'R1', 'to' => 'R2', 'type' => 'door'],
        ['from' => 'R1', 'to' => 'R6', 'type' => 'open'],
        ['from' => 'R2', 'to' => 'R3', 'type' => 'open'],
        ['from' => 'R2', 'to' => 'R5', 'type' => 'open'],
        ['from' => 'R3', 'to' => 'R4', 'type' => 'door'],
        ['from' => 'R5', 'to' => 'R6', 'type' => 'door'],

        // Aile ouest ↔ corps central
        ['from' => 'R4', 'to' => 'B5', 'type' => 'door'],
        ['from' => 'R5', 'to' => 'B1', 'type' => 'open'],
        ['from' => 'R6', 'to' => 'B7', 'type' => 'door'],

        // Corps central
        ['from' => 'B1', 'to' => 'B2', 'type' => 'open'],
        ['from' => 'B1', 'to' => 'B4', 'type' => 'open'],
        ['from' => 'B1', 'to' => 'B7', 'type' => 'door'],
        ['from' => 'B2', 'to' => 'B5', 'type' => 'open'],
        ['from' => 'B2', 'to' => 'B3', 'type' => 'door'],
        ['from' => 'B3', 'to' => 'B5', 'type' => 'door'],
        ['from' => 'B4', 'to' => 'B6', 'type' => 'open'],
        ['from' => 'B6', 'to' => 'B7', 'type' => 'open'],

        // Corps central ↔ communs
        ['from' => 'B3', 'to' => 'G7', 'type' => 'door'],
        ['from' => 'B4', 'to' => 'G2', 'type' => 'door'],
        ['from' => 'B6', 'to' => 'G1', 'type' => 'open'],

        // Communs
        ['from' => 'G1', 'to' => 'G2', 'type' => 'open'],
        ['from' => 'G1', 'to' => 'G3', 'type' => 'door'],
        ['from' => 'G2', 'to' => 'G4', 'type' => 'open'],
        ['from' => 'G2', 'to' => 'G7', 'type' => 'open'],
        ['from' => 'G3', 'to' => 'G4', 'type' => 'open'],
        ['from' => 'G4', 'to' => 'G5', 'type' => 'door'],
        ['from' => 'G5', 'to' => 'G6', 'type' => 'door'],
        ['from' => 'G5', 'to' => 'G7', 'type' => 'open'],

        // Passages secrets
        ['from' => 'R4', 'to' => 'G3', 'type' => 'secret_1'],
        ['from' => 'R3', 'to' => 'G4', 'type' => 'secret_2'],
    ],
];
