<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_forms_but_cannot_open_protected_pages(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();

        foreach (['/dashboard', '/my-tickets', '/my-tickets/create', '/tickets', '/users'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_registration_always_creates_a_user_with_a_hashed_password(): void
    {
        $this->post('/register', [
            'name' => 'Anna Kowalska',
            'username' => 'AnNa.K_1-2',
            'email' => 'anna@example.com',
            'password' => 'bezpieczne123',
            'password_confirmation' => 'bezpieczne123',
            'role' => 'ADMIN',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'anna@example.com')->firstOrFail();
        $this->assertSame('USER', $user->role);
        $this->assertSame('anna.k_1-2', $user->username);
        $this->assertNotSame('bezpieczne123', $user->password);
        $this->assertTrue(Hash::check('bezpieczne123', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertRedirect('/my-tickets');
    }

    public function test_registration_validates_required_fields_email_and_password(): void
    {
        $this->post('/register', [])->assertSessionHasErrors(['name', 'username', 'email', 'password']);
        $this->post('/register', [
            'name' => 'Anna',
            'email' => 'bledny-adres',
            'password' => '123',
            'password_confirmation' => 'inne',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->createUser('USER', 'anna@example.com');
        $this->post('/register', [
            'name' => 'Anna',
            'email' => 'anna@example.com',
            'password' => 'bezpieczne123',
            'password_confirmation' => 'bezpieczne123',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_each_role_logs_in_and_reaches_its_own_panel(): void
    {
        foreach (['USER' => '/my-tickets', 'TECHNICIAN' => '/tickets', 'ADMIN' => '/users'] as $role => $panel) {
            $user = $this->createUser($role, strtolower($role).'@example.com');
            $this->post('/login', [
                'login' => $user->email,
                'password' => 'bezpieczne123',
            ])->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($user);
            $this->get('/dashboard')->assertRedirect($panel);
            $this->get($panel)->assertOk();
            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_username_format_and_uniqueness_are_checked_before_registration(): void
    {
        $this->createUser('USER', 'anna@example.com');
        foreach (['AnNa', 'ab', str_repeat('a', 31), 'żaneta', 'jan nowak', ' jan', 'jan ', 'jan@konto'] as $invalid) {
            $this->post('/register', [
                'name' => 'Jan Nowak', 'username' => $invalid, 'email' => 'jan@example.com',
                'password' => 'bezpieczne123', 'password_confirmation' => 'bezpieczne123',
            ])->assertSessionHasErrors('username');
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_login_accepts_a_username_in_either_case(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');
        foreach (['anna', 'AnNa'] as $login) {
            $this->post('/login', ['login' => $login, 'password' => 'bezpieczne123'])->assertRedirect('/dashboard');
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_invalid_login_does_not_authenticate(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');

        $this->post('/login', [])->assertSessionHasErrors(['login', 'password']);
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'blednehaslo',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    private function createUser(string $role, string $email): User
    {
        return User::create([
            'name' => 'Anna Kowalska',
            'email' => $email,
            'username' => strstr($email, '@', true),
            'password' => Hash::make('bezpieczne123'),
            'role' => $role,
        ]);
    }
}
