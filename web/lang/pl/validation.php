<?php

// Only the rules the panel uses; anything missing falls back to English.
return [
    'required' => 'Pole :attribute jest wymagane.',
    'email' => 'Pole :attribute musi być poprawnym adresem e-mail.',
    'confirmed' => 'Pola :attribute się nie zgadzają.',
    'string' => 'Pole :attribute musi być tekstem.',
    'min' => ['string' => 'Pole :attribute musi mieć co najmniej :min znaków.'],
    'max' => ['string' => 'Pole :attribute może mieć najwyżej :max znaków.'],
    'current_password' => 'Nieprawidłowe hasło.',
    'password' => [
        'letters' => 'Hasło musi zawierać literę.',
        'mixed' => 'Hasło musi zawierać małą i wielką literę.',
        'numbers' => 'Hasło musi zawierać cyfrę.',
        'symbols' => 'Hasło musi zawierać znak specjalny.',
        'uncompromised' => 'To hasło wyciekło w sieci. Wybierz inne.',
    ],
    'attributes' => [
        'name' => 'imię', 'email' => 'e-mail', 'password' => 'hasło', 'code' => 'kod', 'recovery_code' => 'kod zapasowy',
    ],
];
