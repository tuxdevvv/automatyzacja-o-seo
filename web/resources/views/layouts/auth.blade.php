@extends('layouts.base')
@section('body')
<main class="auth">
    <div class="card">
        <span class="brand">@include('partials.logo', ['color' => '#101D49']) Kopalnia Stron</span>
        @yield('content')
    </div>
</main>
@endsection
