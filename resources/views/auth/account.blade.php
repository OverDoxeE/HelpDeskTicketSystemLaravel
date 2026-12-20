@extends('layouts.app')

@section('title', 'Moje konto')

@section('content')
    <h1>Moje konto</h1>
    <p>Login: <strong>{{ auth()->user()->username }}</strong></p>

    <form method="POST" action="{{ route('account.password') }}" class="form-card">
        @csrf
        @method('PUT')
        <h2>Zmiana hasła</h2>
        <label for="current_password">Aktualne hasło</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>

        <label for="password">Nowe hasło (minimum 8 znaków)</label>
        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>

        <label for="password_confirmation">Potwierdzenie nowego hasła</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button type="submit">Zmień hasło</button>
    </form>
@endsection
