@extends('layouts.auth')

@section('title', 'Create an account')

@section('form')
    <form action="{{ url('/register') }}" method="POST" class="auth__form" novalidate data-loader="button">
        @csrf
        <a href="{{ route('login') }}" class="auth__back"><span aria-hidden="true">&larr;</span> Back to sign in</a>

        <h1>Create an account</h1>
        <p class="auth__intro">Staff accounts are usually created by the SPD PAY administrator, who also gives you your role.</p>

        @include('auth._field', ['name' => 'name', 'label' => 'Full name', 'autocomplete' => 'name', 'autofocus' => true])
        @include('auth._field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username', 'placeholder' => 'name@example.com'])
        @include('auth._field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'new-password'])
        @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Type it again', 'type' => 'password', 'autocomplete' => 'new-password'])

        <button type="submit" class="btn-gold">Create account <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>

        <p class="auth__help">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
    </form>
@endsection
