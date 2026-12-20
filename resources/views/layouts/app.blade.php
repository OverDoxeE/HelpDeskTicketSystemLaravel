<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HelpDesk') — HelpDesk</title>
    <link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
    <header class="site-header">
        <div class="container header-content">
            <a class="site-name" href="{{ auth()->check() ? route('dashboard') : route('login') }}">HelpDesk</a>

            <nav aria-label="Menu główne">
                @if (auth()->check())
                    @if (auth()->user()->role === 'USER')
                        <a href="{{ route('tickets.mine') }}">Moje zgłoszenia</a>
                        <a href="{{ route('tickets.create') }}">Dodaj zgłoszenie</a>
                    @elseif (auth()->user()->role === 'TECHNICIAN')
                        <a href="{{ route('tickets.index') }}">Wszystkie zgłoszenia</a>
                    @elseif (auth()->user()->role === 'ADMIN')
                        <a href="{{ route('users.index') }}">Użytkownicy</a>
                        <a href="{{ route('tickets.index') }}">Zgłoszenia</a>
                    @endif

                    <a href="{{ route('account') }}">Moje konto</a>
                    <form method="POST" action="{{ route('logout') }}" class="inline-form">
                        @csrf
                        <button type="submit">Wyloguj</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Logowanie</a>
                    <a href="{{ route('register') }}">Rejestracja</a>
                @endif
            </nav>
        </div>
    </header>

    <main class="container">
        @if (auth()->check())
            <p class="signed-in">
                Zalogowano: {{ auth()->user()->name }} ·
                @if (auth()->user()->role === 'USER')
                    Użytkownik
                @endif
                @if (auth()->user()->role === 'TECHNICIAN')
                    Technik
                @endif
                @if (auth()->user()->role === 'ADMIN')
                    Administrator
                @endif
            </p>
        @endif

        @if (session('status'))
            <div class="message success" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="message error" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="message error" role="alert">
                <p>Popraw błędy w formularzu:</p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
