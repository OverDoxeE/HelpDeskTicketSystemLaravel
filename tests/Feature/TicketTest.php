<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_creates_a_new_ticket_and_sees_only_their_own_tickets(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');
        $other = $this->createUser('USER', 'jan@example.com');
        Ticket::create([
            'user_id' => $other->id,
            'title' => 'Cudze zgłoszenie',
            'description' => 'Problem innej osoby.',
            'status' => 'Nowe',
        ]);

        $this->actingAs($user)->get('/my-tickets/create')->assertOk();
        $this->post('/my-tickets', [
            'title' => 'Nie działa drukarka',
            'description' => 'Drukarka nie drukuje dokumentów.',
            'user_id' => $other->id,
            'status' => 'Zamknięte',
        ])->assertRedirect('/my-tickets');

        $this->assertDatabaseHas('tickets', [
            'user_id' => $user->id,
            'title' => 'Nie działa drukarka',
            'status' => 'Nowe',
        ]);
        $this->get('/my-tickets')
            ->assertOk()
            ->assertSee('Nie działa drukarka')
            ->assertDontSee('Cudze zgłoszenie');
    }

    public function test_ticket_requires_title_and_description(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');

        $this->actingAs($user)->post('/my-tickets', [])
            ->assertSessionHasErrors(['title', 'description']);

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_technician_sees_authors_and_changes_only_the_status(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');
        $technician = $this->createUser('TECHNICIAN', 'technik@example.com');
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'title' => 'Awaria poczty',
            'assigned_to' => $technician->id,
            'description' => 'Nie mogę odebrać wiadomości.',
            'status' => 'Nowe',
        ]);

        $this->actingAs($technician)->get('/tickets')
            ->assertOk()
            ->assertSee('Awaria poczty')
            ->assertSee($user->name);

        foreach (['W trakcie', 'Zamknięte', 'Nowe'] as $status) {
            $this->put('/tickets/'.$ticket->id, [
                'status' => $status,
                'title' => 'Podmieniony temat',
                'user_id' => $technician->id,
            ])->assertRedirect('/tickets');

            $this->assertDatabaseHas('tickets', [
                'id' => $ticket->id,
                'user_id' => $user->id,
                'title' => 'Awaria poczty',
                'status' => $status,
            ]);
        }

        $this->put('/tickets/'.$ticket->id, ['status' => 'Nieznany'])
            ->assertSessionHasErrors('status');
        $this->assertSame('Nowe', $ticket->fresh()->status);
    }

    public function test_ticket_routes_enforce_roles_on_the_server(): void
    {
        $user = $this->createUser('USER', 'anna@example.com');
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'title' => 'Awaria monitora',
            'description' => 'Monitor nie wyświetla obrazu.',
            'status' => 'Nowe',
        ]);

        $this->actingAs($user)->get('/tickets')->assertForbidden();
        $this->put('/tickets/'.$ticket->id, ['status' => 'Zamknięte'])->assertForbidden();

        $admin = $this->createUser('ADMIN', 'admin@example.com');
        $this->actingAs($admin)->get('/users')->assertOk()->assertSee(route('tickets.index'));
        $this->get('/tickets')->assertOk()
            ->assertSee($ticket->title)->assertSee($user->email)->assertSee($ticket->status)
            ->assertDontSee('name="status"', false);
        $this->put('/tickets/'.$ticket->id, ['status' => 'Zamknięte'])->assertForbidden();

        foreach (['TECHNICIAN', 'ADMIN'] as $role) {
            $account = $this->createUser($role, 'creator-'.strtolower($role).'@example.com');
            $this->actingAs($account)->get('/my-tickets')->assertForbidden();
            $this->get('/my-tickets/create')->assertForbidden();
            $this->post('/my-tickets', [
                'title' => 'Nieuprawnione zgłoszenie',
                'description' => 'Próba dodania.',
            ])->assertForbidden();
        }

        $this->assertDatabaseCount('tickets', 1);
        $this->assertSame('Nowe', $ticket->fresh()->status);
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
