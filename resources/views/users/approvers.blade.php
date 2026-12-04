@extends('layouts.app')

@section('title', 'Approver access')

@section('content')
    <div class="page-head">
        <div>
            <h1>Approver access</h1>
            <p class="muted">
                Every approver 1 and approver 2 account, and the departments whose forms each of them may review.
                Tick every department a person should see, then save. All departments ticked means full access.
            </p>
        </div>
        <a href="{{ route('users.index') }}" class="button ghost">Back to users</a>
    </div>

    @include('partials.list-search', [
        'action' => route('users.approvers'),
        'search' => $search,
        'placeholder' => 'Name, email, department or role…',
    ])

    @if ($approvers->isEmpty())
        <div class="empty">
            {{ $search !== '' ? 'No approver matches your search.' : 'No approver accounts have been created yet.' }}
        </div>
    @else
        <div class="stack">
            @foreach ($approvers as $approver)
                @php
                    $restricted = $approver->approverDepartments();
                    $selected = $restricted === [] ? \App\Models\User::DEPARTMENTS : $restricted;
                @endphp

                <form method="POST" action="{{ route('users.approver-departments.update', $approver) }}"
                    class="form-sheet" style="max-width: 100%;">
                    @csrf
                    @method('PUT')

                    <div class="page-head" style="margin-bottom: 12px;">
                        <div>
                            <h2 style="margin: 0;">{{ $approver->name }}</h2>
                            <p class="muted" style="margin: 4px 0 0;">
                                <span class="mono">{{ $approver->email }}</span>
                                · {{ $approver->department ?? 'No department' }}
                                · {{ $approver->roleLabel() }}
                            </p>
                        </div>
                        <span class="badge {{ $approver->seesAllDepartments() ? 'status-approved' : 'status-pending' }}">
                            {{ $approver->departmentAccessLabel() }}
                        </span>
                    </div>

                    <fieldset class="field" style="border: 0; padding: 0; margin: 0;">
                        <legend class="meta-label">Departments this approver can review</legend>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 8px 16px;">
                            @foreach (\App\Models\User::DEPARTMENTS as $department)
                                <label style="display: flex; gap: 8px; align-items: center; font-weight: 400;">
                                    <input type="checkbox" name="departments[]" value="{{ $department }}"
                                        @checked(in_array($department, old('departments', $selected), true))>
                                    <span>{{ $department }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="submit-bar" style="margin-top: 12px;">
                        <p class="muted">Forms are matched to the department of the preparer who submitted them.</p>
                        <button type="submit" class="button small primary">Save access</button>
                    </div>
                </form>
            @endforeach
        </div>

        <p class="pager-info">
            Showing {{ $approvers->firstItem() }}–{{ $approvers->lastItem() }} of {{ $approvers->total() }} approvers
        </p>
        {{ $approvers->links('pagination.simple') }}
    @endif
@endsection
