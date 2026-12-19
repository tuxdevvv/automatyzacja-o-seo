@extends('layouts.app')
@section('title', 'Klienci')
@section('content')
    <h1>Klienci</h1>

    <section class="card">
        <h2>Lista</h2>
        @if ($clients->isEmpty())
            <p class="empty">Nie ma jeszcze klientów. Dodaj pierwszego poniżej (możesz zacząć od siebie i własnej strony).</p>
        @else
            <div class="table-box">
                <table class="t">
                    <thead><tr>
                        <th scope="col">Klient</th>
                        <th scope="col">Kontakt</th>
                        <th scope="col" style="width:14%">Strony</th>
                        <th scope="col" style="width:14%">Konta</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($clients as $client)
                        <tr>
                            <td><a href="{{ route('admin.clients.show', $client) }}">{{ $client->name }}</a></td>
                            <td>{{ $client->contact_email ?? '—' }}</td>
                            <td>{{ $client->sites_count }}</td>
                            <td>{{ $client->users_count }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>Nowy klient</h2>
        <form method="POST" action="{{ route('admin.clients.store') }}" class="row">
            @csrf
            <label>Nazwa firmy lub osoby<input type="text" name="name" value="{{ old('name') }}" required maxlength="120"></label>
            <label>E-mail kontaktowy <span class="hint">(opcjonalnie)</span><input type="email" name="contact_email" value="{{ old('contact_email') }}" maxlength="190"></label>
            <button class="btn primary" type="submit">Dodaj klienta</button>
        </form>
    </section>
@endsection
