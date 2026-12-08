@extends('layouts.auth')

@section('title', 'Forgot password')

@section('form')
    <form action="{{ url('/password/email') }}" method="POST" class="auth__form" novalidate data-loader="button">
        @csrf
        <a href="{{ route('login') }}" class="auth__back"><span aria-hidden="true">&larr;</span> Back to sign in</a>

        <h1>Forgot your password?</h1>
        <p class="auth__intro">Enter the email address you sign in with. We'll email you a link to choose a new password.</p>

        @if (session('status'))
            <div class="alert alert--ok" role="status">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @include('auth._field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username', 'placeholder' => 'name@example.com', 'autofocus' => true])

        <button type="submit" class="btn-gold">Email me a reset link <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>

        <p class="auth__help">No email arriving? Check your junk folder, or ask the SPD PAY administrator to set a new password for you.</p>
    </form>
@endsection
