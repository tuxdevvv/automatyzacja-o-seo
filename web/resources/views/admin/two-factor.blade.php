@extends('layouts.app')
@section('title', 'Bezpieczeństwo')
@section('content')
    <h1>Logowanie dwuetapowe</h1>

    @if (! $enabled)
        <section class="card">
            <p>Panel admina wymaga kodu z telefonu. Zainstaluj aplikację uwierzytelniającą (np. Google Authenticator, Microsoft Authenticator albo Aegis) i kliknij poniżej.</p>
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button class="btn primary" type="submit">Włącz kod z telefonu</button>
            </form>
        </section>
    @elseif (! $confirmed)
        <section class="card">
            <h2>1. Zeskanuj kod aplikacją</h2>
            <div class="qr">{!! $qr !!}</div>
            <h2>2. Wpisz kod z aplikacji</h2>
            <form method="POST" action="{{ route('two-factor.confirm') }}" class="stack" style="max-width:320px">
                @csrf
                <label>Kod
                    <input type="text" name="code" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code" required>
                </label>
                <button class="btn primary" type="submit">Potwierdź</button>
            </form>
        </section>
    @else
        <section class="card">
            <span class="chip ok"><span class="dot"></span> Włączone</span>
            <p>Przy każdym logowaniu panel poprosi o kod z telefonu.</p>
            @if ($recoveryCodes)
                <h2>Kody zapasowe</h2>
                <p>Zapisz je w bezpiecznym miejscu (nie w telefonie). Każdy działa raz, gdy nie masz telefonu.</p>
                <pre class="codes">{{ implode("\n", $recoveryCodes) }}</pre>
            @endif
            <form method="POST" action="{{ route('admin.two-factor.codes') }}">
                @csrf
                <button class="btn" type="submit">Wygeneruj nowe kody zapasowe</button>
            </form>
        </section>
    @endif
@endsection
