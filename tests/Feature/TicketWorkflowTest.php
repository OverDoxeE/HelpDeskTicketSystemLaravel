<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();
        $this->author = $this->account('Autorka', 'USER');
        $this->ticket = $this->author->tickets()->create([
            'title' => 'Awaria drukarki',
            'description' => 'Drukarka wyświetla błąd papieru.',
        ])->refresh();
    }

    public function test_owner_reads_and_comments_as_the_signed_in_user(): void
    {
        $other = $this->account('Jan', 'USER');
        $this->actingAs($this->author)->get(route('tickets.show', $this->ticket))
            ->assertOk()->assertSee($this->ticket->description)->assertSee('Nieprzypisane')
            ->assertSee(route('tickets.mine'))->assertDontSee('name="user_id"', false);

        $content = 'Papier <nadal> się zacina.';
        $this->post(route('comments.store', $this->ticket), ['content' => $content, 'user_id' => $other->id])
            ->assertRedirectToRoute('tickets.show', $this->ticket)->assertSessionHas('status');
        $this->assertDatabaseHas('comments', [
            'ticket_id' => $this->ticket->id, 'user_id' => $this->author->id, 'content' => $content,
        ]);
        $this->get(route('tickets.show', $this->ticket))->assertSee($content)->assertDontSee('<nadal>', false);
    }

    public function test_other_user_and_guest_cannot_read_or_comment(): void
    {
        $details = route('tickets.show', $this->ticket);
        $comments = route('comments.store', $this->ticket);
        $this->get($details)->assertRedirectToRoute('login');
        $this->post($comments, ['content' => 'Od gościa'])->assertRedirectToRoute('login');

        $this->actingAs($this->account('Jan', 'USER'))->get($details)->assertForbidden();
        $this->post($comments, ['content' => 'Cudze zgłoszenie'])->assertForbidden();
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_staff_can_read_and_comment_regardless_of_assignment(): void
    {
        $technician = $this->account('Technik', 'TECHNICIAN');
        $admin = $this->account('Admin', 'ADMIN');
        $other = $this->account('Inny', 'TECHNICIAN');

        foreach ([null, $other->id] as $assignedTo) {
            $this->ticket->update(['assigned_to' => $assignedTo]);
            foreach ([$technician, $admin] as $account) {
                $this->actingAs($account)->get(route('tickets.show', $this->ticket))
                    ->assertOk()->assertSee($assignedTo ? $other->name : 'Nieprzypisane');
                $this->post(route('comments.store', $this->ticket), ['content' => 'Sprawdzam drukarkę.'])
                    ->assertRedirectToRoute('tickets.show', $this->ticket);
                $this->assertDatabaseHas('comments', ['ticket_id' => $this->ticket->id, 'user_id' => $account->id]);
            }
        }
        $this->assertDatabaseCount('comments', 4);
    }

    public function test_comment_requires_text_of_at_most_2000_characters(): void
    {
        $this->actingAs($this->author);
        $url = route('comments.store', $this->ticket);
        foreach (['', " \n ", str_repeat('ą', 2001)] as $invalid) {
            $this->post($url, ['content' => $invalid])->assertSessionHasErrors('content');
        }
        $this->assertDatabaseCount('comments', 0);
        $this->post($url, ['content' => str_repeat('ą', 2000)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('comments', 1);
    }

    public function test_comments_show_author_date_and_content_oldest_first(): void
    {
        $admin = $this->account('Admin', 'ADMIN');
        $this->travelTo(now()->startOfMinute());
        $this->ticket->comments()->create(['user_id' => $admin->id, 'content' => 'Drugi wpis']);
        $this->travel(-1)->hours();
        $first = $this->ticket->comments()->create(['user_id' => $this->author->id, 'content' => 'Pierwszy wpis']);

        $this->actingAs($this->author)->get(route('tickets.show', $this->ticket))
            ->assertSeeInOrder([$first->created_at->format('d.m.Y H:i'), 'Pierwszy wpis', $admin->name, 'Drugi wpis']);
    }

    public function test_admin_assigns_reassigns_and_clears_only_the_technician(): void
    {
        $admin = $this->account('Admin', 'ADMIN');
        $first = $this->account('Pierwszy', 'TECHNICIAN');
        $second = $this->account('Drugi', 'TECHNICIAN');
        $this->actingAs($admin)->get(route('tickets.index'))->assertSee($second->email)
            ->assertDontSee('<option value="'.$this->author->id.'"', false);
        $url = route('tickets.assign', $this->ticket);
        foreach ([$first->id, $second->id, ''] as $assignee) {
            $this->put($url, ['assigned_to' => $assignee, 'user_id' => $admin->id, 'status' => 'Zamknięte'])
                ->assertRedirectToRoute('tickets.index')->assertSessionHas('status');
            $this->assertDatabaseHas('tickets', [
                'id' => $this->ticket->id, 'assigned_to' => $assignee ?: null,
                'user_id' => $this->author->id, 'status' => 'Nowe',
            ]);
        }
        foreach ([$this->author->id, $admin->id, 9999] as $invalid) {
            $this->put($url, ['assigned_to' => $invalid])->assertSessionHasErrors('assigned_to');
        }
        $this->assertNull($this->ticket->fresh()->assigned_to);
    }

    public function test_technician_needs_the_current_assignment_to_change_status(): void
    {
        $first = $this->account('Pierwszy', 'TECHNICIAN');
        $second = $this->account('Drugi', 'TECHNICIAN');
        $url = route('tickets.update', $this->ticket);
        $this->actingAs($first)->put($url, ['status' => 'W trakcie'])->assertForbidden();
        $this->ticket->update(['assigned_to' => $first->id]);
        $this->get(route('tickets.show', $this->ticket))->assertSee('name="status"', false);
        $this->put($url, ['status' => 'W trakcie'])->assertRedirectToRoute('tickets.index');
        $this->ticket->update(['assigned_to' => $second->id]);
        $this->get(route('tickets.index'))->assertSee($second->name)->assertDontSee('name="status"', false);
        $this->put($url, ['status' => 'Zamknięte'])->assertForbidden();
        $this->assertSame('W trakcie', $this->ticket->fresh()->status);
    }

    public function test_only_admin_can_assign_or_delete_a_closed_ticket(): void
    {
        $technician = $this->account('Technik', 'TECHNICIAN');
        $this->ticket->update(['status' => 'Zamknięte', 'assigned_to' => $technician->id]);
        $this->ticket->comments()->create(['user_id' => $technician->id, 'content' => 'Gotowe']);
        foreach ([$technician, $this->author] as $account) {
            $this->actingAs($account)->put(route('tickets.assign', $this->ticket), ['assigned_to' => ''])
                ->assertForbidden();
            $this->delete(route('tickets.destroy', $this->ticket))->assertForbidden();
        }
        $this->actingAs($this->account('Admin', 'ADMIN'))->get(route('tickets.index'))->assertSee('Usuń zgłoszenie');
        $this->delete(route('tickets.destroy', $this->ticket))->assertRedirectToRoute('tickets.index')
            ->assertSessionHas('status');
        $this->assertModelMissing($this->ticket);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_admin_cannot_delete_a_new_or_in_progress_ticket(): void
    {
        $this->actingAs($this->account('Admin', 'ADMIN'));
        foreach (['Nowe', 'W trakcie'] as $status) {
            $this->ticket->update(['status' => $status]);
            $this->get(route('tickets.index'))->assertDontSee('Usuń zgłoszenie');
            $this->delete(route('tickets.destroy', $this->ticket))->assertSessionHas('error');
            $this->assertModelExists($this->ticket);
        }
    }

    public function test_changing_a_technicians_role_or_deleting_the_account_clears_assignments(): void
    {
        $this->actingAs($this->account('Admin', 'ADMIN'));
        $technician = $this->account('Pierwszy', 'TECHNICIAN');
        $this->ticket->update(['assigned_to' => $technician->id]);
        $this->put(route('users.update', $technician), [
            'name' => $technician->name, 'email' => $technician->email, 'role' => 'USER',
            'username' => $technician->username,
        ])->assertSessionHasNoErrors();
        $this->assertNull($this->ticket->fresh()->assigned_to);

        $other = $this->account('Drugi', 'TECHNICIAN');
        $this->ticket->update(['assigned_to' => $other->id]);
        $this->delete(route('users.destroy', $other))->assertRedirectToRoute('users.index');
        $this->assertNull($this->ticket->fresh()->assigned_to);
    }

    public function test_admin_cannot_delete_an_author_of_comments(): void
    {
        $technician = $this->account('Technik', 'TECHNICIAN');
        $comment = $this->ticket->comments()->create(['user_id' => $technician->id, 'content' => 'Diagnoza']);
        $this->actingAs($this->account('Admin', 'ADMIN'))->delete(route('users.destroy', $technician))
            ->assertSessionHas('error', 'Nie można usunąć użytkownika, który ma komentarze.');
        $this->assertModelExists($technician);
        $this->assertModelExists($comment);
    }

    public function test_creation_accepts_a_priority_and_defaults_to_normal_for_duplicate_titles(): void
    {
        $fields = ['title' => $this->ticket->title, 'description' => 'Druga drukarka'];
        $this->actingAs($this->author)->get('/my-tickets/create')->assertSee('selected>Normalny</option>', false);
        $this->post('/my-tickets', $fields)->assertSessionHasNoErrors();
        $this->post('/my-tickets', $fields + ['priority' => 'Wysoki'])->assertSessionHasNoErrors();
        $this->assertSame(['Normalny', 'Normalny', 'Wysoki'], Ticket::orderBy('id')->pluck('priority')->all());
        $this->post('/my-tickets', $fields + ['priority' => 'Pilny'])->assertSessionHasErrors('priority');
        $this->assertDatabaseCount('tickets', 3);
    }

    public function test_only_admin_changes_priority_independently_of_status_and_assignment(): void
    {
        $tech = $this->account('Technik', 'TECHNICIAN');
        $this->ticket->update(['assigned_to' => $tech->id, 'status' => 'W trakcie']);
        $url = route('tickets.priority', $this->ticket);
        foreach ([$this->author, $tech] as $user) {
            $this->actingAs($user)->put($url, ['priority' => 'Wysoki'])->assertForbidden();
        }
        $this->actingAs($this->account('Admin', 'ADMIN'))->put($url, ['priority' => 'Pilny'])
            ->assertSessionHasErrors('priority');
        $this->assertSame('Normalny', $this->ticket->fresh()->priority);
        $this->put($url, ['priority' => 'Niski', 'status' => 'Nowe', 'assigned_to' => null])
            ->assertRedirectToRoute('tickets.show', $this->ticket);
        $this->assertDatabaseHas('tickets', [
            'id' => $this->ticket->id, 'priority' => 'Niski', 'status' => 'W trakcie', 'assigned_to' => $tech->id,
        ]);
    }

    public function test_lists_show_each_tickets_id_priority_and_comment_count(): void
    {
        $second = $this->author->tickets()->create([
            'title' => $this->ticket->title, 'description' => 'Inna drukarka', 'priority' => 'Wysoki',
        ]);
        foreach (['Pierwsza uwaga', 'Druga uwaga'] as $content) {
            $second->comments()->create(['user_id' => $this->author->id, 'content' => $content]);
        }
        foreach ([$this->author, $this->account('Technik', 'TECHNICIAN'), $this->account('Admin', 'ADMIN')] as $user) {
            $list = $user->role === 'USER' ? '/my-tickets' : '/tickets';
            $response = $this->actingAs($user)->get($list)->assertOk();
            foreach ([[$this->ticket, 0], [$second, 2]] as [$ticket, $count]) {
                $this->assertMatchesRegularExpression(
                    '~<td>#'.$ticket->id.'</td>\s*<td>'.$ticket->title.'</td>\s*<td>'.$ticket->priority.'</td>\s*<td>'.$count.'</td>~u',
                    $response->getContent()
                );
            }
        }
        $this->get(route('tickets.show', $second))->assertSee('#'.$second->id)
            ->assertSeeInOrder(['Pierwsza uwaga', 'Druga uwaga']);
        $this->get(route('tickets.show', $this->ticket))->assertDontSee('Pierwsza uwaga')->assertDontSee('Druga uwaga');
    }

    private function account(string $name, string $role): User
    {
        return User::create([
            'name' => $name, 'role' => $role, 'email' => strtolower($name).'@example.com',
            'username' => strtolower($name),
            'password' => Hash::make('bezpieczne123'),
        ]);
    }
}
