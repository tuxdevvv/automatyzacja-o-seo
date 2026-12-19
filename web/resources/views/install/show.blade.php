@extends('layouts.auth')
@section('title', 'Instalacja')
@section('content')
    <h1>Instalacja panelu</h1>
    @include('partials.errors')
    <div class="stack">
        <p><strong>Baza danych:</strong>
            @if ($dbOk) <span class="chip ok">połączono</span> @else <span class="chip bad">brak połączenia ({{ $dbError }})</span> @endif
        </p>
        @if (! $dbOk)
            <p class="muted">Sprawdź DB_DATABASE, DB_USERNAME i DB_PASSWORD w pliku .env.</p>
        @elseif (! $migrated || $pending)
            <p>{{ $migrated ? 'Do wykonania: '.count($pending).' zmian w bazie.' : 'Baza jest pusta. Krok 1: załóż tabele.' }}</p>
            <form method="POST" action="{{ route('install.migrate', $token) }}">
                @csrf
                <button class="btn dark" type="submit">Uruchom migracje</button>
            </form>
        @else
            <p><span class="chip ok">tabele aktualne</span></p>
        @endif
    </div>
    @if ($dbOk && $migrated && ! $pending && ! $hasAdmin)
        <h2>Krok 2: pierwszy admin</h2>
        <form method="POST" action="{{ route('install.admin', $token) }}" class="stack">
            @csrf
            <label>Imię<input type="text" name="name" value="{{ old('name') }}" required></label>
            <label>E-mail<input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"></label>
            <label>Hasło (min. 12 znaków)<input type="password" name="password" required autocomplete="new-password"></label>
            <label>Powtórz hasło<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="btn primary" type="submit">Utwórz admina</button>
        </form>
    @elseif ($hasAdmin)
        <p class="notice">Gotowe. Usuń linię <span class="mono">INSTALL_TOKEN</span> z pliku .env.</p>
    @endif
@endsection
