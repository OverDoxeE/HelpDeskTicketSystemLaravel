@extends('layouts.app')

@section('title', 'Brak dostępu')

@section('content')
    <h1>Brak dostępu</h1>
    <p>Nie masz uprawnień do tej strony ani operacji.</p>
    <a class="button" href="{{ route('dashboard') }}">Wróć do swojego panelu</a>
@endsection
