@extends('layouts.base')
@section('body')
<header class="topbar">
    <a class="brand" href="{{ route('panel') }}">@include('partials.logo') Kopalnia Stron</a>
    @auth
        <nav aria-label="Menu">
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Pulpit</a>
                <a href="{{ route('admin.clients.index') }}" @if (request()->routeIs('admin.clients.*')) aria-current="page" @endif>Klienci</a>
                <a href="{{ route('admin.audit') }}" @if (request()->routeIs('admin.audit')) aria-current="page" @endif>Dziennik</a>
                <a href="{{ route('admin.two-factor') }}" @if (request()->routeIs('admin.two-factor')) aria-current="page" @endif>Bezpieczeństwo</a>
            @else
                <a href="{{ route('client.dashboard') }}" @if (request()->routeIs('client.dashboard')) aria-current="page" @endif>Start</a>
            @endif
        </nav>
        <div class="who">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn link" style="color:#fff" type="submit">Wyloguj</button>
            </form>
        </div>
    @endauth
</header>
<main class="wrap">
    @include('partials.errors')
    @yield('content')
</main>
@endsection
