<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->isVisibleTo($request->user()), 403);

        $data = $request->validate([
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $ticket->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $data['content'],
        ]);

        return redirect()->route('tickets.show', $ticket)->with('status', 'Dodano komentarz.');
    }
}
