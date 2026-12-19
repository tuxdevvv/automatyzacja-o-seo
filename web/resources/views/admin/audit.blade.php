@extends('layouts.app')
@section('title', 'Dziennik')
@section('content')
    <h1>Dziennik zdarzeń</h1>
    <section class="card">
        @if ($entries->isEmpty())
            <p class="empty">Pusto.</p>
        @else
            <div class="table-box">
                <table class="t">
                    <thead><tr>
                        <th scope="col" style="width:18%">Kiedy</th>
                        <th scope="col" style="width:22%">Kto</th>
                        <th scope="col" style="width:24%">Co</th>
                        <th scope="col">Szczegóły</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($entries as $entry)
                        <tr>
                            <td>{{ $entry->created_at->timezone(config('panel.display_timezone'))->format('d.m.Y H:i') }}</td>
                            <td>{{ $entry->user?->name ?? '—' }}<br><span class="hint mono">{{ $entry->ip }}</span></td>
                            <td>{{ $labels[$entry->action] ?? $entry->action }}</td>
                            <td class="mono">{{ $entry->details ? json_encode($entry->details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="head">
                @if ($entries->previousPageUrl())<a href="{{ $entries->previousPageUrl() }}">← Nowsze</a>@else<span></span>@endif
                @if ($entries->nextPageUrl())<a href="{{ $entries->nextPageUrl() }}">Starsze →</a>@endif
            </div>
        @endif
    </section>
@endsection
