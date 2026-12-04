@extends('layouts.app')

@section('title', 'Change password')

@section('content')
    <div class="page-head">
        <div>
            <h1>Change password</h1>
            <p class="muted">Change the password you use to sign in to the portal. This works for every role: preparer, approver 1, approver 2 and IT.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('password.change.store') }}" class="form-sheet" style="max-width: 640px;">
        @csrf

        <div class="stack">
            <div class="field">
                <label>Signed in as</label>
                <input type="text" value="{{ auth()->user()->name }} ({{ auth()->user()->email }})" disabled>
                <span class="note">{{ auth()->user()->roleLabel() }}</span>
            </div>

            <div class="field">
                <label for="current_password">Current password *</label>
                <div class="password-wrap">
                    <input id="current_password" type="password" name="current_password" autocomplete="current-password" required autofocus>
                    <button type="button" class="password-toggle" data-password-toggle="current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.5 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <span class="note">The password you signed in with.</span>
            </div>

            <div class="field">
                <label for="password">New password *</label>
                <div class="password-wrap">
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.5 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <span class="note">At least 8 characters.</span>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm new password *</label>
                <div class="password-wrap">
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" data-password-toggle="password_confirmation" aria-label="Show password" aria-pressed="false" title="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.5 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <div class="submit-bar">
            <p class="muted">If you cannot remember your current password, sign out and use "Forgot password?" on the sign-in page.</p>
            <button type="submit" class="button primary">Save new password</button>
        </div>
    </form>
@endsection
