<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $tickets = Ticket::with(['user', 'technician'])->withCount('comments')->latest()->get();
        $technicians = $request->user()->role === 'ADMIN'
            ? User::where('role', 'TECHNICIAN')->orderBy('name')->get()
            : collect();

        return view('tickets.index', compact('tickets', 'technicians'));
    }

    public function mine(Request $request)
    {
        $tickets = $request->user()->tickets()->with('technician')->withCount('comments')->latest()->get();

        return view('tickets.mine', compact('tickets'));
    }

    public function create()
    {
        return view('tickets.create');
    }

    public function show(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->isVisibleTo($request->user()), 403);
        $ticket->load(['user', 'technician', 'comments.user']);

        return view('tickets.show', compact('ticket'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'priority' => ['sometimes', 'required', Rule::in(Ticket::PRIORITIES)],
        ]);

        $request->user()->tickets()->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'] ?? 'Normalny',
            'status' => 'Nowe',
        ]);

        return redirect()->route('tickets.mine')->with('status', 'Zgłoszenie zostało dodane.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        DB::transaction(function () use ($request, $ticket) {
            $current = Ticket::lockForUpdate()->findOrFail($ticket->id);
            abort_unless($current->assigned_to === $request->user()->id, 403);
            $data = $request->validate([
                'status' => ['required', 'in:Nowe,W trakcie,Zamknięte'],
            ]);
            $current->update($data);
        });

        return redirect()->route('tickets.index')->with('status', 'Status zgłoszenia został zmieniony.');
    }

    public function assign(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'assigned_to' => ['present', 'nullable', 'integer'],
        ]);

        DB::transaction(function () use ($ticket, $data) {
            if ($data['assigned_to'] !== null) {
                $technician = User::where('role', 'TECHNICIAN')->lockForUpdate()->find($data['assigned_to']);
                if (! $technician) {
                    throw ValidationException::withMessages(['assigned_to' => 'Wybierz osobę z rolą technika.']);
                }
            }

            Ticket::lockForUpdate()->findOrFail($ticket->id)->update($data);
        });

        return redirect()->route('tickets.index')->with('status', 'Zapisano przypisanie technika.');
    }

    public function updatePriority(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'priority' => ['required', Rule::in(Ticket::PRIORITIES)],
        ]);
        $ticket->update($data);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Zapisano priorytet zgłoszenia.');
    }

    public function destroy(Ticket $ticket)
    {
        $deleted = Ticket::whereKey($ticket->id)->where('status', 'Zamknięte')->delete();

        if (! $deleted) {
            return redirect()->route('tickets.index')->with('error', 'Można usunąć tylko zamknięte zgłoszenie.');
        }

        return redirect()->route('tickets.index')->with('status', 'Zgłoszenie zostało usunięte.');
    }
}
