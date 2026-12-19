@extends('layouts.auth')
@section('title', 'Potwierdź hasło')
@section('content')
    <h1>Potwierdź hasło</h1>
    <p class="muted">To ustawienie bezpieczeństwa. Wpisz hasło jeszcze raz.</p>
    @include('partials.errors')
    <form method="POST" action="{{ route('password.confirm.store') }}" class="stack">
        @csrf
        <label>Hasło
            <input type="password" name="password" required autofocus autocomplete="current-password">
        </label>
        <button class="btn primary" type="submit">Potwierdź</button>
    </form>
@endsection
