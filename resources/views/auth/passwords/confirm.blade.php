@extends('layouts.auth')

@section('title', 'Confirm your password')

@section('form')
    <form action="{{ route('password.confirm') }}" method="POST" class="auth__form" novalidate data-loader="button">
        @csrf
        <h1>Confirm your password</h1>
        <p class="auth__intro">For your security, type your password again before continuing.</p>

        @include('auth._field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'autofocus' => true])

        <button type="submit" class="btn-gold">Continue <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>

        @if (Route::has('password.request'))
            <p class="auth__help"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        @endif
    </form>
@endsection
