@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
    <div class="auth-shell">
        <div class="auth-card">
            <h1>Forgot password</h1>
            <p class="muted">Enter the email on your account and we will send you a link to choose a new password.</p>

            <form method="POST" action="{{ route('password.email') }}" class="stack">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                </div>
                <button type="submit" class="button primary">Email me a reset link</button>
            </form>

            <p class="auth-foot muted"><a href="{{ route('login') }}">Back to sign in</a></p>
        </div>
    </div>
@endsection
