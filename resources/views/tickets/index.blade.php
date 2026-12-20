@extends('layouts.app')

@section('title', 'Wszystkie zgłoszenia')

@section('content')
    <h1>Wszystkie zgłoszenia</h1>

    @if ($tickets->isEmpty())
        <p>Brak zgłoszeń.</p>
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
                        <th scope="col">Autor</th>
                        <th scope="col">Data dodania</th>
                        <th scope="col">Status</th>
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
                            <td>{{ $ticket->user->name }}<br>{{ $ticket->user->email }}</td>
                            <td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                            <td>
                                @if (auth()->user()->role === 'TECHNICIAN' && $ticket->assigned_to === auth()->id())
                                    @include('tickets._status-form')
                                @else
                                    {{ $ticket->status }}
                                @endif
                            </td>
                            <td>
                                @if (auth()->user()->role === 'ADMIN')
                                    <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="status-form">
                                        @csrf
                                        @method('PUT')
                                        <label for="technician-{{ $ticket->id }}">Technik</label>
                                        <select id="technician-{{ $ticket->id }}" name="assigned_to">
                                            <option value="" @selected($ticket->assigned_to === null)>Nieprzypisane</option>
                                            @foreach ($technicians as $technician)
                                                <option value="{{ $technician->id }}" @selected($ticket->assigned_to === $technician->id)>
                                                    {{ $technician->name }} ({{ $technician->email }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit">Zapisz przypisanie</button>
                                    </form>
                                @else
                                    {{ $ticket->technician?->name ?? 'Nieprzypisane' }}
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('tickets.show', $ticket) }}">Szczegóły</a>
                                @if (auth()->user()->role === 'ADMIN' && $ticket->status === 'Zamknięte')
                                    <form method="POST" action="{{ route('tickets.destroy', $ticket) }}"
                                          onsubmit="return confirm('Usunąć zgłoszenie wraz z jego komentarzami?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="button-danger">Usuń zgłoszenie</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
