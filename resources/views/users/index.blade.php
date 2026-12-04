@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="page-head">
        <div>
            <h1>Users &amp; roles</h1>
            <p class="muted">
                Only IT can create accounts. Choose the roles each person needs: preparer, approver 1, approver 2 or IT. One account can hold several roles.
            </p>
        </div>
        <a href="{{ route('users.create') }}" class="button primary">Add user</a>
    </div>

    @include('partials.list-search', [
        'action' => route('users.index'),
        'search' => $search,
        'placeholder' => 'Name, email, department or role…',
    ])

    @if ($users->isEmpty())
        <div class="empty">
            {{ $search !== '' ? 'No account matches your search.' : 'No accounts have been created yet.' }}
        </div>
    @else
        <table class="list">
            <thead>
                <tr>
                    <th class="col-index">#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Role</th>
                    <th>Added</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td class="col-index">{{ $users->firstItem() + $loop->index }}</td>
                        <td><strong>{{ $user->name }}</strong></td>
                        <td class="mono">{{ $user->email }}</td>
                        <td>{{ $user->department ?? '—' }}</td>
                        <td>
                            @foreach ($user->roleLabels() as $label)
                                <span class="badge status-approved">{{ $label }}</span>
                            @endforeach
                        </td>
                        <td>{{ $user->created_at?->format('d M Y, H:i') }}</td>
                        <td class="actions"><a href="{{ route('users.edit', $user) }}">Edit roles</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="pager-info">
            Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} accounts
        </p>
        {{ $users->links('pagination.simple') }}
    @endif
@endsection
