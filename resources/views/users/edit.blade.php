@extends('layouts.app')

@section('title', 'Edit roles')

@section('content')
    <div class="page-head">
        <div>
            <h1>Edit roles</h1>
            <p class="muted">
                {{ $user->name }} · <span class="mono">{{ $user->email }}</span>
                · {{ $user->department ?? 'No department' }}
            </p>
        </div>
        <a href="{{ route('users.index') }}" class="button ghost">Cancel</a>
    </div>

    <form method="POST" action="{{ route('users.update', $user) }}" class="form-sheet" style="max-width: 640px;">
        @csrf
        @method('PUT')

        <fieldset class="field">
            <legend>Roles *</legend>
            <div class="stack" style="gap: 8px;">
                @foreach (\App\Models\User::roles() as $value => $label)
                    <label style="display: flex; gap: 8px; align-items: center; font-weight: 400;">
                        <input type="checkbox" name="roles[]" value="{{ $value }}"
                            @checked(in_array($value, old('roles', $user->roles ?? []), true))>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
            <span class="note">
                Tick every role this person needs. Giving one account both approver roles lets that person give the
                first and the second approval.
            </span>
        </fieldset>

        <div class="submit-bar">
            <p class="muted">Changes apply the next time this person signs in or loads a page.</p>
            <button type="submit" class="button primary">Save roles</button>
        </div>
    </form>
@endsection
