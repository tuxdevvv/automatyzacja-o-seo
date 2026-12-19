@extends('layouts.app')
@section('title', 'Start')
@section('content')
    <h1>Dzień dobry, {{ auth()->user()->name }}</h1>
    @if ($sites->isEmpty())
        <section class="card">
            <p>Przygotowujemy Twoją stronę do pierwszej analizy. Pojawi się tutaj, gdy będzie gotowa.</p>
        </section>
    @else
        <div class="grid">
            @foreach ($sites as $site)
                @php($last = $site->lastCheck())
                <section class="card">
                    <span class="label">Twoja strona</span>
                    <h2>{{ $site->domain }}</h2>
                    <p>@include('partials.check-summary', ['task' => $last])</p>
                    <a href="{{ route('client.sites.show', $site) }}">Szczegóły</a>
                </section>
            @endforeach
        </div>
    @endif
@endsection
