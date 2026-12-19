@extends('layouts.auth')
@section('title', 'Kod z telefonu')
@section('content')
    <h1>Kod z telefonu</h1>
    <p class="muted">Otwórz aplikację uwierzytelniającą i wpisz 6-cyfrowy kod.</p>
    @include('partials.errors')
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="stack">
        @csrf
        <label>Kod
            <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" autofocus>
        </label>
        <button class="btn primary" type="submit">Potwierdź</button>
    </form>
    <details>
        <summary style="cursor:pointer;min-height:44px;display:flex;align-items:center">Nie mam telefonu: użyj kodu zapasowego</summary>
        <form method="POST" action="{{ route('two-factor.login.store') }}" class="stack">
            @csrf
            <label>Kod zapasowy
                <input type="text" name="recovery_code" autocomplete="off">
            </label>
            <button class="btn" type="submit">Potwierdź kodem zapasowym</button>
        </form>
    </details>
@endsection
