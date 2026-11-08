@extends('layouts.app')

@section('title', 'Rejestracja')

@section('content')
    <section class="form-panel">
        <h1>Rejestracja</h1>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf

            <label for="name">Imię</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" maxlength="255" autocomplete="given-name" required autofocus>

            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required>

            <label for="password">Hasło (minimum 8 znaków)</label>
            <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>

            <label for="password_confirmation">Powtórz hasło</label>
            <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" autocomplete="new-password" required>

            <button type="submit">Utwórz konto</button>
        </form>
        <p>Masz już konto? <a href="{{ route('login') }}">Zaloguj się</a>.</p>
    </section>
@endsection
