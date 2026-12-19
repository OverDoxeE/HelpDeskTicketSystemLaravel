@extends('layouts.app')

@section('title', 'Edycja użytkownika')

@section('content')
    <h1>Edycja użytkownika</h1>
    <form class="form-card" method="POST" action="{{ route('users.update', $user) }}">
        @csrf
        @method('PUT')
        @include('users._form', ['editing' => true])
        <div class="form-actions">
            <button class="button" type="submit">Zapisz zmiany</button>
            <a href="{{ route('users.index') }}">Wróć do listy użytkowników</a>
        </div>
    </form>
@endsection
