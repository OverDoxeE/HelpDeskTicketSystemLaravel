<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index()
    {
        $tickets = Ticket::with('user')->latest()->get();

        return view('tickets.index', compact('tickets'));
    }

    public function mine(Request $request)
    {
        $tickets = $request->user()->tickets()->latest()->get();

        return view('tickets.mine', compact('tickets'));
    }

    public function create()
    {
        return view('tickets.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
        ]);

        $request->user()->tickets()->create([
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'Nowe',
        ]);

        return redirect()->route('tickets.mine')->with('status', 'Zgłoszenie zostało dodane.');
    }

    public function update(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'status' => ['required', 'in:Nowe,W trakcie,Zamknięte'],
        ]);

        $ticket->update($data);

        return redirect()->route('tickets.index')->with('status', 'Status zgłoszenia został zmieniony.');
    }
}
