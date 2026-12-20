<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_one_admin_and_does_not_reset_existing_data(): void
    {
        config(['admin.name' => 'Administrator', 'admin.email' => 'admin@example.com', 'admin.password' => 'bezpieczne123']);
        $this->seed();

        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertSame('ADMIN', $admin->role);
        $this->assertSame(strtolower(config('admin.username')), $admin->username);
        $this->assertTrue(Hash::check('bezpieczne123', $admin->password));

        config(['admin.name' => 'Inne imię', 'admin.password' => 'innehaslo123']);
        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Administrator', $admin->fresh()->name);
        $this->assertTrue(Hash::check('bezpieczne123', $admin->fresh()->password));
    }

    public function test_seeder_does_not_take_over_an_existing_user_account(): void
    {
        $user = User::create([
            'name' => 'Anna',
            'username' => 'anna',
            'email' => 'anna@example.com',
            'password' => Hash::make('hasloanny123'),
            'role' => 'USER',
        ]);
        config(['admin.name' => 'Administrator', 'admin.email' => $user->email, 'admin.password' => 'bezpieczne123']);

        $this->seed();

        $this->assertDatabaseCount('users', 1);
        $this->assertSame('USER', $user->fresh()->role);
        $this->assertSame('Anna', $user->fresh()->name);
        $this->assertTrue(Hash::check('hasloanny123', $user->fresh()->password));
    }

    public function test_seeder_requires_all_admin_settings(): void
    {
        foreach (['name', 'username', 'email', 'password'] as $missing) {
            config(['admin.name' => 'Administrator', 'admin.username' => 'admin', 'admin.email' => 'admin@example.com', 'admin.password' => 'bezpieczne123']);
            config(['admin.'.$missing => '']);

            $this->seed();

            $this->assertDatabaseCount('users', 0);
        }
    }
}
