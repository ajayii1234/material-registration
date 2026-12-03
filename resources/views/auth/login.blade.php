@extends('layouts.app')

@section('title', 'Material Registration')

@section('content')
    <div class="auth-shell">
        <div class="auth-card">
            <div class="auth-brand">
                <span class="brand-title">EUROMEGA</span>
                <span class="brand-sub">ATLANTIC NIGERIA LIMITED</span>
            </div>
            <h1>Sign in</h1>
            <p class="muted">Material Registration Form · EuroMega Atlantic Nigeria Limited</p>

            <form method="POST" action="{{ route('login') }}" class="stack">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input id="password" type="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                            <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.5 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                        </button>
                    </div>
                </div>
                <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <button type="submit" class="button primary">Sign in</button>
                <p class="forgot"><a href="{{ route('password.request') }}">Forgot password?</a></p>
            </form>

            <p class="auth-foot muted">Accounts are created by IT. Contact IT if you need access.</p>
        </div>
    </div>
@endsection
