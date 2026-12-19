<?php

return [
    // One-time installer (/instalacja). Empty = installer switched off. Set a long random value
    // in .env only for the install or a migration, then remove it.
    'install_token' => env('INSTALL_TOKEN', ''),

    // Stored times stay in UTC; pages show them in this zone.
    'display_timezone' => 'Europe/Warsaw',
];
