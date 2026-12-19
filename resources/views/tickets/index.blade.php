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
                        <th scope="col">Temat</th>
                        <th scope="col">Opis</th>
                        <th scope="col">Autor</th>
                        <th scope="col">Data dodania</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr>
                            <td>{{ $ticket->title }}</td>
                            <td class="description">{{ $ticket->description }}</td>
                            <td>{{ $ticket->user->name }}<br>{{ $ticket->user->email }}</td>
                            <td>{{ $ticket->created_at->format('d.m.Y H:i') }}</td>
                            <td>
                                @if (auth()->user()->role === 'TECHNICIAN')
                                    <form method="POST" action="{{ route('tickets.update', $ticket) }}" class="status-form">
                                        @csrf
                                        @method('PUT')
                                        <label for="status-{{ $ticket->id }}">Status zgłoszenia</label>
                                        <select id="status-{{ $ticket->id }}" name="status" required>
                                            @foreach (['Nowe', 'W trakcie', 'Zamknięte'] as $status)
                                                <option value="{{ $status }}" @selected($ticket->status === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit">Zapisz</button>
                                    </form>
                                @else
                                    {{ $ticket->status }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
