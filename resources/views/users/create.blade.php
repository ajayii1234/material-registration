@extends('layouts.app')

@section('title', 'Add user')

@section('content')
    <div class="page-head">
        <div>
            <h1>Add user</h1>
            <p class="muted">Create an account and choose the roles the person will have in the workflow. One account can hold several roles.</p>
        </div>
        <a href="{{ route('users.index') }}" class="button ghost">Cancel</a>
    </div>

    <form method="POST" action="{{ route('users.store') }}" class="form-sheet" style="max-width: 640px;">
        @csrf

        <div class="stack">
            <div class="field">
                <label for="name">Full name *</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
            </div>

            <div class="field">
                <label for="email">Email *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="off" required>
            </div>

            <div class="field">
                <label for="department">Department *</label>
                <select id="department" name="department" required>
                    <option value="">Select a department</option>
                    @foreach (\App\Models\User::DEPARTMENTS as $department)
                        <option value="{{ $department }}" @selected(old('department') === $department)>{{ $department }}</option>
                    @endforeach
                </select>
            </div>

            <fieldset class="field">
                <legend>Roles *</legend>
                <div class="stack" style="gap: 8px;">
                    @foreach (\App\Models\User::roles() as $value => $label)
                        <label style="display: flex; gap: 8px; align-items: center; font-weight: 400;">
                            <input type="checkbox" name="roles[]" value="{{ $value }}" @checked(in_array($value, old('roles', []), true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <span class="note">Tick every role this person needs. Approver 1 and approver 2 on the same account lets that person give both approvals.</span>
            </fieldset>

            <div class="field">
                <label for="password">Password *</label>
                <div class="password-wrap">
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                    <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.2A9.9 9.9 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1"/><path d="M6.5 6.6A17.4 17.4 0 0 0 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <span class="note">At least 8 characters. Share it with the user; they can ask IT to reset it.</span>
            </div>

            <div class="field">
                <label for="password_confirmation">Confirm password *</label>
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
            <p class="muted">Preparers fill the form, approver 1 gives the first approval, approver 2 the second, and IT registers the material in SAP.</p>
            <button type="submit" class="button primary">Create user</button>
        </div>
    </form>
@endsection
