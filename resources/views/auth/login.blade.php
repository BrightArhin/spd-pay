@extends('layouts.auth')

@section('title', 'Sign in')

@section('form')
    <form action="{{ url('/login') }}" method="POST" class="auth__form" novalidate data-loader="button">
        @csrf
        <a href="{{ url('/') }}" class="auth__back">
            <span aria-hidden="true">&larr;</span> Back to home
        </a>

        <h1>Sign in</h1>
        <p class="auth__intro">Use your SPD PAY staff account to continue.</p>

        @if ($errors->any())
            <div class="alert" role="alert">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/></svg>
                <span>{{ $errors->first('email') ?: $errors->first('password') ?: $errors->first() }}</span>
            </div>
        @endif

        <div class="field">
            <label for="email">Email address</label>
            <div class="field__control">
                <input id="email" type="email" name="email" value="{{ old('email') }}"
                       placeholder="name@example.com" autocomplete="username" required autofocus
                       @if($errors->has('email')) aria-invalid="true" @endif>
            </div>
        </div>

        <div class="field field--password">
            <label for="password">Password</label>
            <div class="field__control">
                <input id="password" type="password" name="password" autocomplete="current-password" required
                       @if($errors->has('password')) aria-invalid="true" @endif>
                <button type="button" class="reveal" aria-controls="password" aria-pressed="false">Show</button>
            </div>
        </div>

        <div class="auth__row">
            <label class="check">
                <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                Keep me signed in
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="auth__link">Forgot your password?</a>
            @endif
        </div>

        <button type="submit" class="btn-gold">
            Sign in
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>

        <p class="auth__help">Can't sign in? Ask the SPD PAY administrator to check your account.</p>
    </form>
@endsection
