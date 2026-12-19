@extends('layouts.app')
@section('title', $site->domain)
@section('content')
    <div class="head">
        <h1>{{ $site->domain }}</h1>
        <a href="{{ route('client.dashboard') }}">← Start</a>
    </div>
    <section class="card">
        <h2>Sprawdzenia</h2>
        @if ($checks->isEmpty())
            <p class="empty">Jeszcze nie sprawdzaliśmy tej strony.</p>
        @else
            <div class="table-box">
                <table class="t">
                    <thead><tr><th scope="col" style="width:30%">Kiedy</th><th scope="col" style="width:20%">Stan</th><th scope="col">Wynik</th></tr></thead>
                    <tbody>
                    @foreach ($checks as $task)
                        <tr>
                            <td>{{ $task->created_at->timezone(config('panel.display_timezone'))->format('d.m.Y H:i') }}</td>
                            <td>@include('partials.task-status')</td>
                            <td>@include('partials.check-summary')</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
