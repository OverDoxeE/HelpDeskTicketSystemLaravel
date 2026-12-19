@extends('layouts.app')

@section('title', 'Nowe zgłoszenie')

@section('content')
    <h1>Nowe zgłoszenie</h1>
    <form class="form-card" method="POST" action="{{ route('tickets.store') }}">
        @csrf

        <label for="title">Temat</label>
        <input id="title" type="text" name="title" value="{{ old('title') }}" maxlength="255" required autofocus>

        <label for="description">Opis</label>
        <textarea id="description" name="description" rows="6" required>{{ old('description') }}</textarea>

        <div class="form-actions">
            <button type="submit">Dodaj zgłoszenie</button>
            <a href="{{ route('tickets.mine') }}">Wróć do moich zgłoszeń</a>
        </div>
    </form>
@endsection
