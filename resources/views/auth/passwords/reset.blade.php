@extends('layouts.auth')

@section('title', 'Choose a new password')

@section('form')
    <form action="{{ url('/password/reset') }}" method="POST" class="auth__form" novalidate data-loader="button">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <a href="{{ route('login') }}" class="auth__back"><span aria-hidden="true">&larr;</span> Back to sign in</a>

        <h1>Choose a new password</h1>
        <p class="auth__intro">Use at least 8 characters. Mixing words, numbers and symbols makes it harder to guess.</p>

        @include('auth._field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username', 'value' => old('email', $email ?? request('email'))])
        @include('auth._field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password', 'autofocus' => true])
        @include('auth._field', ['name' => 'password_confirmation', 'label' => 'Type it again', 'type' => 'password', 'autocomplete' => 'new-password'])

        <button type="submit" class="btn-gold">Save new password <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
    </form>
@endsection
