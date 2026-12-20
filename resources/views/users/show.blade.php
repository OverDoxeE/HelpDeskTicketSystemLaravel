@extends('layouts.app')

@section('title', 'Podgląd użytkownika')

@section('content')
    <h1>Podgląd użytkownika</h1>
    <dl>
        <dt>Imię i nazwisko</dt>
        <dd>{{ $user->name }}</dd>
        <dt>Login</dt>
        <dd>{{ $user->username }}</dd>
        <dt>E-mail</dt>
        <dd>{{ $user->email }}</dd>
        <dt>Rola</dt>
        <dd>{{ $user->role }}</dd>
        <dt>Data utworzenia</dt>
        <dd>{{ $user->created_at->format('d.m.Y H:i') }}</dd>
    </dl>
    <div class="form-actions">
        <a class="button" href="{{ route('users.edit', $user) }}">Edytuj</a>
        <a href="{{ route('users.index') }}">Wróć do listy</a>
        @if ($user->id !== auth()->id())
            <form class="inline-form" method="POST" action="{{ route('users.destroy', $user) }}">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">Usuń użytkownika</button>
            </form>
        @endif
    </div>
@endsection
