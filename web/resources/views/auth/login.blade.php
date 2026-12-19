@extends('layouts.auth')
@section('title', 'Logowanie')
@section('content')
    <h1>Zaloguj się</h1>
    @include('partials.errors')
    <form method="POST" action="{{ route('login.store') }}" class="stack">
        @csrf
        <label>E-mail
            <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        </label>
        <label>Hasło
            <input type="password" name="password" required autocomplete="current-password">
        </label>
        <label class="check"><input type="checkbox" name="remember" value="1"> Zapamiętaj mnie na tym urządzeniu</label>
        <button class="btn primary" type="submit">Zaloguj</button>
    </form>
    <p class="muted" style="font-size:14px">Nie pamiętasz hasła? Napisz do nas, ustawimy nowe.</p>
@endsection
