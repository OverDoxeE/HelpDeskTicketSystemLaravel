@extends('layouts.app')

@section('title', 'Nowy użytkownik')

@section('content')
    <h1>Nowy użytkownik</h1>
    <form class="form-card" method="POST" action="{{ route('users.store') }}">
        @csrf
        @include('users._form', ['editing' => false])
        <div class="form-actions">
            <button class="button" type="submit">Dodaj użytkownika</button>
            <a href="{{ route('users.index') }}">Wróć do listy użytkowników</a>
        </div>
    </form>
@endsection
