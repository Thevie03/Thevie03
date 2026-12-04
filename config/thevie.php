<?php

// Informations commerciales affichées sur la landing page (modifiables ici)
return [
    'nom' => 'TheVie',

    'contact' => [
        'email' => 'thevie06@gmail.com',
        'telephone' => '07 09 68 67 51',
        'telephone_lien' => '+2250709686751',
        'whatsapp' => '2250709686751',
    ],

    'formules' => [
        ['nom' => 'Mensuel', 'prix' => 20900, 'periode' => 'mois', 'mois' => 1],
        ['nom' => 'Trimestriel', 'prix' => 56000, 'periode' => '3 mois', 'mois' => 3],
        ['nom' => 'Annuel', 'prix' => 180000, 'periode' => 'an', 'mois' => 12, 'mise_en_avant' => true],
    ],

    'utilisateurs' => '3 utilisateurs : vous + 2 employés',

    // Valeurs possibles de boutiques.theme_color (toute autre valeur => default)
    'themes' => ['default', 'blue', 'green', 'purple', 'orange', 'abaya'],
];
