@extends('layouts.app')

@section('title', 'Moje zgłoszenia')

@section('content')
    <h1>Moje zgłoszenia</h1>
    <p><a class="button" href="{{ route('tickets.create') }}">Dodaj zgłoszenie</a></p>

    @if ($tickets->isEmpty())
        <p>Nie masz jeszcze zgłoszeń.</p>
    @else
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Temat</th>
                        <th scope="col">Priorytet</th>
                        <th scope="col">Komentarze</th>
                        <th scope="col">Opis</th>
                        <th scope="col">Status</th>
                        <th scope="col">Data dodania</th>
                        <th scope="col">Przypisany technik</th>
                        <th scope="col">Działania</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr>
                            <td>#{{ $ticket->id }}</td>
                            <td>{{ $ticket->title }}</td>
                            <td>{{ $ticket->priority }}</td>
                            <td>{{ $ticket->comments_count }}</td>
                            <td class="description">{{ $ticket->description }}</td>
                            <td>{{ $ticket->status }}</td>
                            <td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                            <td>{{ $ticket->technician?->name ?? 'Nieprzypisane' }}</td>
                            <td><a href="{{ route('tickets.show', $ticket) }}">Szczegóły</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
