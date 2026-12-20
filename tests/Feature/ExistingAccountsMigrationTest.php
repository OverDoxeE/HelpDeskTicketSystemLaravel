<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExistingAccountsMigrationTest extends TestCase
{
    public function test_upgrade_preserves_existing_accounts_tickets_and_comments(): void
    {
        config([
            'database.default' => 'upgrade',
            'database.connections.upgrade' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true,
            ],
        ]);
        $this->artisan('migrate', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_11_08_000001_create_tickets_table.php',
            'database/migrations/2026_12_20_000001_add_assigned_to_to_tickets_table.php',
            'database/migrations/2026_12_20_000002_create_comments_table.php',
        ]])->assertSuccessful();

        $password = Hash::make('dawnehaslo123');
        foreach ([12 => 'USER', 85 => 'TECHNICIAN'] as $id => $role) {
            DB::table('users')->insert([
                'id' => $id, 'name' => 'Jan Nowak', 'role' => $role,
                'email' => $id.'@example.com', 'password' => $password,
            ]);
        }
        $ticket = DB::table('tickets')->insertGetId([
            'title' => 'Drukarka', 'description' => 'Brak papieru', 'user_id' => 12,
            'assigned_to' => 85, 'status' => 'W trakcie',
        ]);
        DB::table('comments')->insert(['ticket_id' => $ticket, 'user_id' => 85, 'content' => 'Sprawdzam']);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertDatabaseCount('users', 2);
        foreach ([12 => 'USER', 85 => 'TECHNICIAN'] as $id => $role) {
            $this->assertDatabaseHas('users', [
                'id' => $id, 'name' => 'Jan Nowak', 'role' => $role, 'username' => 'user-'.$id,
                'email' => $id.'@example.com', 'password' => $password,
            ]);
        }
        $this->assertDatabaseHas('tickets', [
            'id' => $ticket, 'user_id' => 12, 'assigned_to' => 85, 'status' => 'W trakcie', 'priority' => 'Normalny',
        ]);
        $this->assertDatabaseHas('comments', ['ticket_id' => $ticket, 'user_id' => 85, 'content' => 'Sprawdzam']);
        foreach (['12@example.com', 'user-12'] as $login) {
            $this->post('/login', ['login' => $login, 'password' => 'dawnehaslo123'])->assertRedirect('/dashboard');
            $this->assertSame(12, auth()->id());
            $this->post('/logout');
        }
    }
}
