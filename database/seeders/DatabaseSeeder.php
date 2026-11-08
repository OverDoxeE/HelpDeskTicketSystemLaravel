<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'name' => config('admin.name'),
            'email' => config('admin.email'),
            'password' => config('admin.password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            $this->command?->error('Ustaw poprawne ADMIN_NAME, ADMIN_EMAIL i ADMIN_PASSWORD (co najmniej 8 znaków) w pliku .env.');

            return;
        }

        if (User::where('email', $data['email'])->exists()) {
            $this->command?->info('Konto z tym adresem e-mail już istnieje. Nie zmieniono jego danych ani roli.');

            return;
        }

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'ADMIN',
        ]);

        $this->command?->info('Utworzono konto administratora.');
    }
}
