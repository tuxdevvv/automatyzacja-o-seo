@extends('layouts.app')
@section('title', 'Start')
@section('content')
    <h1>Dzień dobry, {{ auth()->user()->name }}</h1>
    <section class="card">
        <p>Tu zobaczysz stan swojej strony, zmiany do zatwierdzenia i raporty. Przygotowujemy pierwszą analizę.</p>
    </section>
@endsection
