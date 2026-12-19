@if ($errors->any())
    <div class="errors" role="alert">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
@php($statuses = [
    'two-factor-authentication-enabled' => 'Zeskanuj kod i wpisz cyfry z aplikacji, żeby dokończyć.',
    'two-factor-authentication-confirmed' => 'Kod z telefonu włączony.',
    'two-factor-authentication-disabled' => 'Kod z telefonu wyłączony.',
    'recovery-codes-generated' => 'Nowe kody zapasowe gotowe.',
])
@if (session('status'))
    <div class="notice" role="status">{{ $statuses[session('status')] ?? session('status') }}</div>
@endif
