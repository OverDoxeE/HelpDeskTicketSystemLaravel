@extends('layouts.app')

@section('title', 'Użytkownicy')

@section('content')
    <h1>Użytkownicy</h1>
    <p><a class="button" href="{{ route('users.create') }}">Dodaj użytkownika</a></p>

    @if ($users->isEmpty())
        <p>Brak użytkowników.</p>
    @else
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Imię i nazwisko</th>
                        <th scope="col">Login</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Rola</th>
                        <th scope="col">Operacje</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->username }}</td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->role }}</td>
                            <td>
                                <a href="{{ route('users.show', $user) }}">Podgląd</a>
                                <a href="{{ route('users.edit', $user) }}">Edytuj</a>
                                @if ($user->id !== auth()->id())
                                    <form class="inline-form" method="POST" action="{{ route('users.destroy', $user) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="button button-danger" type="submit">Usuń</button>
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
