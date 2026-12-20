<?php

return [
    'required' => 'Pole :attribute jest wymagane.',
    'present' => 'Brakuje pola :attribute.',
    'integer' => 'Pole :attribute musi zawierać liczbę całkowitą.',
    'string' => 'Pole :attribute musi być tekstem.',
    'email' => 'Podaj poprawny adres e-mail.',
    'unique' => 'Podany :attribute jest już zajęty.',
    'confirmed' => 'Potwierdzenie pola :attribute nie jest zgodne.',
    'in' => 'Wybrana wartość pola :attribute jest nieprawidłowa.',
    'min' => [
        'string' => 'Pole :attribute musi mieć co najmniej :min znaków.',
    ],
    'max' => [
        'string' => 'Pole :attribute może mieć najwyżej :max znaków.',
    ],
    'attributes' => [
        'name' => 'imię',
        'email' => 'e-mail',
        'password' => 'hasło',
        'role' => 'rola',
        'title' => 'temat',
        'description' => 'opis',
        'status' => 'status',
        'priority' => 'priorytet',
        'content' => 'treść komentarza',
        'assigned_to' => 'przypisany technik',
    ],
];
