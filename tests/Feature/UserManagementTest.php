<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_has_full_user_crud_and_can_change_roles(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $this->actingAs($admin)->get('/users')->assertOk();
        $this->get('/users/create')->assertOk();
        $response = $this->post('/users', [
            'name' => 'Jan Nowak',
            'username' => 'Jan.Nowak',
            'email' => 'jan@example.com',
            'password' => 'bezpieczne123',
            'password_confirmation' => 'bezpieczne123',
            'role' => 'USER',
        ]);

        $user = User::where('email', 'jan@example.com')->firstOrFail();
        $response->assertRedirectToRoute('users.show', $user);
        $this->assertTrue(Hash::check('bezpieczne123', $user->password));
        $this->assertSame('jan.nowak', $user->username);
        $this->get('/users/'.$user->id)->assertOk()->assertSee('Jan Nowak');
        $this->get('/users/'.$user->id.'/edit')->assertOk();

        $this->put('/users/'.$user->id, [
            'name' => 'Jan Technik',
            'username' => 'Jan.Technik',
            'email' => 'jan.technik@example.com',
            'password' => 'nowehaslo123',
            'password_confirmation' => 'nowehaslo123',
            'role' => 'TECHNICIAN',
        ])->assertRedirect('/users/'.$user->id);

        $user->refresh();
        $this->assertSame('Jan Technik', $user->name);
        $this->assertSame('jan.technik', $user->username);
        $this->assertSame('jan.technik@example.com', $user->email);
        $this->assertSame('TECHNICIAN', $user->role);
        $this->assertTrue(Hash::check('nowehaslo123', $user->password));

        $this->put('/users/'.$user->id, [
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
            'role' => 'ADMIN',
        ])->assertRedirect('/users/'.$user->id);
        $this->assertTrue(Hash::check('nowehaslo123', $user->fresh()->password));
        $this->assertSame('ADMIN', $user->fresh()->role);

        $this->delete('/users/'.$user->id)->assertRedirect('/users');
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_user_forms_validate_data(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $other = $this->createUser('USER', 'anna@example.com');
        $this->actingAs($admin)->post('/users', [])
            ->assertSessionHasErrors(['name', 'username', 'email', 'password', 'role']);

        $this->post('/users', [
            'name' => 'Jan',
            'email' => 'niepoprawny-email',
            'password' => '123',
            'password_confirmation' => 'inne',
            'role' => 'SUPERADMIN',
        ])->assertSessionHasErrors(['email', 'password', 'role']);

        $this->post('/users', [
            'name' => 'Jan',
            'email' => $other->email,
            'password' => 'bezpieczne123',
            'password_confirmation' => 'bezpieczne123',
            'role' => 'USER',
        ])->assertSessionHasErrors('email');

        $this->put('/users/'.$other->id, [
            'name' => '',
            'email' => $admin->email,
            'password' => '123',
            'password_confirmation' => 'inne',
            'role' => 'SUPERADMIN',
        ])->assertSessionHasErrors(['name', 'email', 'password', 'role']);

        $this->assertDatabaseCount('users', 2);
        $this->assertSame('USER', $other->fresh()->role);
    }

    public function test_admin_cannot_reuse_another_accounts_login(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $user = $this->createUser('USER', 'anna@example.com');
        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name, 'username' => 'ADmin', 'email' => $user->email, 'role' => $user->role,
        ])->assertSessionHasErrors('username');
        $this->assertSame('anna', $user->fresh()->username);
    }

    public function test_admin_cannot_delete_self_or_demote_the_last_admin(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $this->actingAs($admin)->delete('/users/'.$admin->id)->assertRedirect();
        $this->put('/users/'.$admin->id, [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'USER',
        ])->assertRedirect();

        $this->assertSame('ADMIN', $admin->fresh()->role);

        $this->createUser('ADMIN', 'drugi.admin@example.com');
        $this->delete('/users/'.$admin->id)->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_an_author_of_tickets(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $user = $this->createUser('USER', 'anna@example.com');
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'title' => 'Awaria komputera',
            'description' => 'Komputer nie uruchamia się.',
            'status' => 'Nowe',
        ]);

        $this->actingAs($admin)->delete('/users/'.$user->id)->assertRedirect();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'user_id' => $user->id]);
    }

    public function test_admin_can_demote_self_when_another_admin_exists(): void
    {
        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $this->createUser('ADMIN', 'drugi.admin@example.com');

        $this->actingAs($admin)->put('/users/'.$admin->id, [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'USER',
        ])->assertRedirect('/dashboard');

        $this->assertSame('USER', $admin->fresh()->role);
        $this->actingAs($admin->fresh())->get('/dashboard')->assertRedirect('/my-tickets');
        $this->get('/users')->assertForbidden();
    }

    public function test_user_and_technician_cannot_use_any_user_management_route(): void
    {
        $target = $this->createUser('USER', 'cel@example.com');

        foreach (['USER', 'TECHNICIAN'] as $role) {
            $account = $this->createUser($role, strtolower($role).'@example.com');
            $this->actingAs($account)->get('/users')->assertForbidden();
            $this->get('/users/create')->assertForbidden();
            $this->get('/users/'.$target->id)->assertForbidden();
            $this->get('/users/'.$target->id.'/edit')->assertForbidden();
            $this->post('/users', [
                'name' => 'Intruz',
                'email' => 'intruz@example.com',
                'password' => 'bezpieczne123',
                'password_confirmation' => 'bezpieczne123',
                'role' => 'ADMIN',
            ])->assertForbidden();
            $this->put('/users/'.$target->id, [
                'name' => $target->name,
                'email' => $target->email,
                'role' => 'ADMIN',
            ])->assertForbidden();
            $this->delete('/users/'.$target->id)->assertForbidden();
        }

        $this->assertDatabaseCount('users', 3);
        $this->assertSame('USER', $target->fresh()->role);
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
