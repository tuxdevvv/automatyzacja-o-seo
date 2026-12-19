@extends('layouts.app')
@section('title', 'Pulpit')
@section('content')
    <h1>Pulpit</h1>

    @unless ($workerSecretSet)
        <div class="errors" role="alert">Brak klucza <span class="mono">WORKER_SECRET</span> w .env. Worker nie może się połączyć (to bezpieczne ustawienie, dopóki go nie podłączymy).</div>
    @endunless

    <div class="grid">
        <section class="card {{ $workerOnline ? '' : 'dark' }}">
            <span class="label">Worker w domu</span>
            @if ($workerOnline)
                <span class="chip ok"><span class="dot"></span> Online</span>
            @else
                <span class="chip bad"><span class="dot"></span> Offline</span>
            @endif
            <p class="{{ $workerOnline ? 'muted' : '' }}" style="font-size:14px">
                @if ($workerSeenAt)
                    Ostatni kontakt {{ $workerSeenAt->diffForHumans() }}, wersja {{ $workerVersion }}
                @else
                    Jeszcze się nie zgłosił.
                @endif
            </p>
        </section>
        <section class="card">
            <span class="label">Klienci / strony</span>
            <span class="big">{{ $clients }} / {{ $sites }}</span>
            <a href="{{ route('admin.clients.index') }}">{{ $clients ? 'Zobacz klientów' : 'Dodaj pierwszego klienta' }}</a>
        </section>
        <section class="card">
            <span class="label">Zadania w kolejce</span>
            <span class="big">{{ $queued }}</span>
        </section>
        <section class="card">
            <span class="label">Błędy (24 h)</span>
            <span class="big">{{ $failed24h }}</span>
        </section>
    </div>

    <section class="card">
        <h2>Ostatnie zadania</h2>
        @if ($tasks->isEmpty())
            <p class="muted">Brak zadań. Dodaj klienta i stronę, potem kliknij „Sprawdź teraz”.</p>
        @else
            <div class="table-box">
                <table class="t">
                    <thead><tr>
                        <th scope="col" style="width:22%">Kiedy</th>
                        <th scope="col" style="width:18%">Typ</th>
                        <th scope="col" style="width:20%">Strona</th>
                        <th scope="col" style="width:14%">Stan</th>
                        <th scope="col" style="width:26%">Wynik</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($tasks as $task)
                        <tr>
                            <td>{{ $task->created_at->timezone(config('panel.display_timezone'))->format('d.m H:i') }}</td>
                            <td class="mono">{{ $task->type }}</td>
                            <td>{{ $task->site_alias }}</td>
                            <td>
                                @include('partials.task-status')
                            </td>
                            <td class="mono">{{ $task->error ?? ($task->result ? json_encode($task->result, JSON_UNESCAPED_UNICODE) : '—') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
