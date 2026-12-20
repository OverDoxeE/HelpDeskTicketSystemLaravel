<?php

return [
    'required' => 'Pole :attribute jest wymagane.',
    'present' => 'Brakuje pola :attribute.',
    'integer' => 'Pole :attribute musi zawierać liczbę całkowitą.',
    'regex' => 'Pole :attribute ma nieprawidłowy format.',
    'custom' => [
        'username' => [
            'regex' => 'Login może zawierać litery A–Z, cyfry, kropki, myślniki i podkreślenia.',
        ],
    ],
    'string' => 'Pole :attribute musi być tekstem.',
    'email' => 'Podaj poprawny adres e-mail.',
    'unique' => 'Podany :attribute jest już zajęty.',
    'confirmed' => 'Potwierdzenie pola :attribute nie jest zgodne.',
    'current_password' => 'Aktualne hasło jest nieprawidłowe.',
    'in' => 'Wybrana wartość pola :attribute jest nieprawidłowa.',
    'min' => [
        'string' => 'Pole :attribute musi mieć co najmniej :min znaków.',
    ],
    'max' => [
        'string' => 'Pole :attribute może mieć najwyżej :max znaków.',
    ],
    'attributes' => [
        'name' => 'imię i nazwisko',
        'username' => 'login',
        'login' => 'login lub e-mail',
        'email' => 'e-mail',
        'password' => 'hasło',
        'current_password' => 'aktualne hasło',
        'role' => 'rola',
        'title' => 'temat',
        'description' => 'opis',
        'status' => 'status',
        'priority' => 'priorytet',
        'content' => 'treść komentarza',
        'assigned_to' => 'przypisany technik',
    ],
];
