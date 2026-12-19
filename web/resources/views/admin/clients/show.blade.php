@extends('layouts.app')
@section('title', $client->name)
@section('content')
    <div class="head">
        <h1>{{ $client->name }}</h1>
        <a href="{{ route('admin.clients.index') }}">← Wszyscy klienci</a>
    </div>
    @if ($client->contact_email)
        <p class="muted">Kontakt: {{ $client->contact_email }}</p>
    @endif

    <section class="card">
        <h2>Strony</h2>
        @if ($sites->isEmpty())
            <p class="empty">Brak stron. Dodaj pierwszą poniżej.</p>
        @else
            <div class="table-box">
                <table class="t">
                    <thead><tr>
                        <th scope="col">Domena</th>
                        <th scope="col" style="width:18%">Skrót dla workera</th>
                        <th scope="col" style="width:16%">Rodzaj</th>
                        <th scope="col" style="width:22%">Ostatnie sprawdzenie</th>
                        <th scope="col" style="width:16%"><span class="sr-only">Akcje</span></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($sites as $site)
                        @php($last = $site->lastCheck())
                        <tr>
                            <td>{{ $site->domain }}</td>
                            <td class="mono">{{ $site->alias }}</td>
                            <td>{{ $platforms[$site->platform] ?? $site->platform }}</td>
                            <td>@include('partials.check-summary', ['task' => $last])
                                @if ($last?->finished_at)<br><span class="hint">{{ $last->finished_at->timezone(config('panel.display_timezone'))->format('d.m.Y H:i') }}</span>@endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.sites.check', $site) }}">
                                    @csrf
                                    <button class="btn" type="submit">Sprawdź teraz</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <h3>Dodaj stronę</h3>
        <form method="POST" action="{{ route('admin.clients.sites.store', $client) }}" class="row">
            @csrf
            <label>Domena<input type="text" name="domain" value="{{ old('domain') }}" placeholder="przyklad.pl" required maxlength="190" autocapitalize="none" spellcheck="false"></label>
            <label>Skrót <span class="hint">(puste = z domeny)</span><input type="text" name="alias" value="{{ old('alias') }}" maxlength="40" autocapitalize="none" spellcheck="false"></label>
            <label>Rodzaj
                <select name="platform">
                    @foreach ($platforms as $value => $label)
                        <option value="{{ $value }}" @selected(old('platform', 'wordpress') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn dark" type="submit">Dodaj stronę</button>
        </form>
        <p class="hint">Skrót łączy stronę z wpisem w rejestrze hostingów workera w domu. Dane logowania do hostingu nigdy nie trafiają do panelu.</p>
    </section>

    <section class="card">
        <h2>Konta klienta</h2>
        @if ($users->isEmpty())
            <p class="empty">Klient nie ma jeszcze konta w panelu.</p>
        @else
            <ul>
                @foreach ($users as $user)
                    <li>{{ $user->name }} <span class="muted">({{ $user->email }})</span></li>
                @endforeach
            </ul>
        @endif
        <h3>Załóż konto</h3>
        <form method="POST" action="{{ route('admin.clients.users.store', $client) }}" class="row">
            @csrf
            <label>Imię<input type="text" name="name" value="{{ old('name') }}" required maxlength="120"></label>
            <label>E-mail (login)<input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="off"></label>
            <label>Hasło (min. 12 znaków)<input type="password" name="password" required autocomplete="new-password"></label>
            <label>Powtórz hasło<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <button class="btn dark" type="submit">Załóż konto</button>
        </form>
        <p class="hint">Klient widzi wyłącznie strony tego klienta.</p>
    </section>
@endsection
