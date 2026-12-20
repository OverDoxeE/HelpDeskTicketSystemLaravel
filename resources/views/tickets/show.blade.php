@extends('layouts.app')

@section('title', 'Szczegóły zgłoszenia')

@section('content')
    <p><a href="{{ route(auth()->user()->role === 'USER' ? 'tickets.mine' : 'tickets.index') }}">Wróć do listy zgłoszeń</a></p>
    <h1>#{{ $ticket->id }} — {{ $ticket->title }}</h1>
    <dl class="form-card">
        <dt>Opis</dt>
        <dd class="description">{{ $ticket->description }}</dd>
        <dt>Autor</dt>
        <dd>{{ $ticket->user->name }}</dd>
        <dt>Data zgłoszenia</dt>
        <dd>{{ $ticket->created_at->format('d.m.Y H:i') }}</dd>
        <dt>Status</dt>
        <dd>
            @if (auth()->user()->role === 'TECHNICIAN' && $ticket->assigned_to === auth()->id())
                @include('tickets._status-form')
            @else
                {{ $ticket->status }}
            @endif
        </dd>
        <dt>Przypisany technik</dt>
        <dd>{{ $ticket->technician?->name ?? 'Nieprzypisane' }}</dd>
        <dt>Priorytet</dt>
        <dd>
            @if (auth()->user()->role === 'ADMIN')
                <form method="POST" action="{{ route('tickets.priority', $ticket) }}">
                    @csrf
                    @method('PUT')
                    <select name="priority" aria-label="Priorytet" required>
                        @foreach (\App\Models\Ticket::PRIORITIES as $priority)
                            <option @selected($ticket->priority === $priority)>{{ $priority }}</option>
                        @endforeach
                    </select>
                    <button type="submit">Zapisz priorytet</button>
                </form>
            @else
                {{ $ticket->priority }}
            @endif
        </dd>
    </dl>

    <h2>Komentarze</h2>
    @forelse ($ticket->comments as $comment)
        <article class="form-card">
            <strong>{{ $comment->user->name }}</strong>
            <time datetime="{{ $comment->created_at->toAtomString() }}">{{ $comment->created_at->format('d.m.Y H:i') }}</time>
            <p class="description">{{ $comment->content }}</p>
        </article>
    @empty
        <p>Brak komentarzy.</p>
    @endforelse

    <form method="POST" action="{{ route('comments.store', $ticket) }}" class="form-card">
        @csrf
        <label for="content">Treść komentarza</label>
        <textarea id="content" name="content" rows="4" maxlength="2000" required>{{ old('content') }}</textarea>
        <button type="submit">Dodaj komentarz</button>
    </form>
@endsection
