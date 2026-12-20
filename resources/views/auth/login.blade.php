@extends('layouts.app')

@section('title', 'Logowanie')

@section('content')
    <section class="form-panel">
        <h1>Logowanie</h1>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <label for="login">Login lub e-mail</label>
            <input id="login" type="text" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus>

            <label for="password">Hasło</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>

            <button type="submit">Zaloguj się</button>
        </form>
        <p>Nie masz konta? <a href="{{ route('register') }}">Zarejestruj się</a>.</p>
    </section>
@endsection
