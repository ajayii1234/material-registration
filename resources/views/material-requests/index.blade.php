@extends('layouts.app')

@section('title', 'My material forms')

@section('content')
    <div class="page-head">
        <div>
            <h1>My material forms</h1>
            <p class="muted">Everything you prepared, its approval status and the SAP code once registered.</p>
        </div>
        <a href="{{ route('requests.create') }}" class="button primary">New material form</a>
    </div>

    @include('partials.list-search', [
        'action' => route('requests.index'),
        'search' => $search,
        'placeholder' => 'Form number, description, material ID, SAP code…',
    ])

    @if ($materialRequests->isEmpty())
        <div class="empty">
            {{ $search !== '' ? 'No form matches your search.' : 'You have not prepared any material registration form yet.' }}
        </div>
    @else
        <table class="list">
            <thead>
                <tr>
                    <th class="col-index">#</th>
                    <th>Form</th>
                    <th>Description</th>
                    <th>Status</th>
                    <th>SAP code</th>
                    <th>Submitted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($materialRequests as $item)
                    <tr>
                        <td class="col-index">{{ $materialRequests->firstItem() + $loop->index }}</td>
                        <td>
                            <strong>{{ $item->short_text }}</strong>
                            <span class="sub">MR-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }} · Ref {{ $item->ref ?: '—' }}</span>
                        </td>
                        <td>{{ $item->description }}</td>
                        <td><span class="badge {{ $item->statusClass() }}">{{ $item->statusLabel() }}</span></td>
                        <td>{{ $item->sap_code ?: '—' }}</td>
                        <td>{{ optional($item->submitted_at)->format('d M Y, H:i') }}</td>
                        <td class="actions">
                            <a href="{{ route('requests.show', $item) }}">View</a>
                            @if ($item->isRejected())
                                <a href="{{ route('requests.edit', $item) }}" class="action-urgent">Correct</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="pager-info">
            Showing {{ $materialRequests->firstItem() }}–{{ $materialRequests->lastItem() }} of {{ $materialRequests->total() }} forms
        </p>
        {{ $materialRequests->links('pagination.simple') }}
    @endif
@endsection
