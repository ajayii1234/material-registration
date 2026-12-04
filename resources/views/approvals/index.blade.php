@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
    <div class="page-head">
        <div>
            <h1>Material registration approvals</h1>
            @php
                $stageLabels = array_map(
                    fn ($stage) => $stage === 1 ? 'first' : 'second',
                    auth()->user()->approvesStages(),
                );
            @endphp

            <p class="muted">
                Every form needs two approvals before IT registers it in SAP. As
                {{ auth()->user()->roleLabel() }} you handle the
                {{ implode(' and ', $stageLabels) }} approval. Review each form
                exactly as it was filled, then approve it or return it for correction.
            </p>
            <p class="muted">
                Departments you can review: <strong>{{ auth()->user()->departmentAccessLabel() }}</strong>
            </p>
        </div>
    </div>

    @include('partials.list-search', [
        'action' => route('approvals.index'),
        'search' => $search,
        'placeholder' => 'Form number, description, material ID, preparer name or email…',
    ])

    <details class="collapsible" id="pending" open>
        <summary>
            <span>Awaiting your approval ({{ $pending->total() }})</span>
            <span class="summary-hint">Latest first · click to hide</span>
        </summary>

        <div class="collapsible-body">
            @if ($pending->isEmpty())
                <div class="empty">
                    {{ $search !== '' ? 'No waiting form matches your search.' : 'Nothing is waiting for your approval right now.' }}
                </div>
            @else
                <table class="list">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            <th>Form</th>
                            <th>Prepared by</th>
                            <th>Stage</th>
                            <th>First approval</th>
                            <th>Submitted</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pending as $item)
                            <tr>
                                <td class="col-index">{{ $pending->firstItem() + $loop->index }}</td>
                                <td>
                                    <strong>{{ $item->short_text }}</strong>
                                    <span class="sub">MR-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }} · {{ $item->description }}</span>
                                </td>
                                <td>@include('partials.person', ['person' => $item->preparer])</td>
                                <td>
                                    <span class="badge {{ $item->approvalStage() === 2 ? 'status-pending' : 'status-approved' }}">
                                        {{ $item->approvalStage() === 2 ? '2nd approval' : '1st approval' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($item->firstApprover)
                                        @include('partials.person', ['person' => $item->firstApprover])
                                        <span class="sub">{{ optional($item->first_approved_at)->format('d M Y, H:i') }}</span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ optional($item->submitted_at)->format('d M Y, H:i') }}</td>
                                <td class="actions"><a href="{{ route('approvals.show', $item) }}" class="button small primary">Review form</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <p class="pager-info">
                    Showing {{ $pending->firstItem() }}–{{ $pending->lastItem() }} of {{ $pending->total() }} forms
                </p>
                {{ $pending->links('pagination.simple') }}
            @endif
        </div>
    </details>

    <details class="collapsible" id="recent" open>
        <summary>
            <span>Recently reviewed ({{ $recent->total() }})</span>
            <span class="summary-hint">Latest first · click to hide</span>
        </summary>

        <div class="collapsible-body">
            @if ($recent->isEmpty())
                <div class="empty">
                    {{ $search !== '' ? 'No reviewed form matches your search.' : 'No forms have been reviewed yet.' }}
                </div>
            @else
                <table class="list">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
                            <th>Form</th>
                            <th>Prepared by</th>
                            <th>Status</th>
                            <th>SAP code</th>
                            <th>Updated</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $item)
                            <tr>
                                <td class="col-index">{{ $recent->firstItem() + $loop->index }}</td>
                                <td>
                                    <strong>{{ $item->short_text }}</strong>
                                    <span class="sub">MR-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }}</span>
                                </td>
                                <td>@include('partials.person', ['person' => $item->preparer])</td>
                                <td><span class="badge {{ $item->statusClass() }}">{{ $item->statusLabel() }}</span></td>
                                <td>{{ $item->sap_code ?: '—' }}</td>
                                <td>{{ $item->updated_at->format('d M Y') }}</td>
                                <td class="actions"><a href="{{ route('approvals.show', $item) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <p class="pager-info">
                    Showing {{ $recent->firstItem() }}–{{ $recent->lastItem() }} of {{ $recent->total() }} forms
                </p>
                {{ $recent->links('pagination.simple') }}
            @endif
        </div>
    </details>
@endsection
