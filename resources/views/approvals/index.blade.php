@extends('layouts.app')

@section('title', 'Approvals')

@section('content')
    <div class="page-head">
        <div>
            <h1>Material registration approvals</h1>
            <p class="muted">
                Every form needs two approvals before IT registers it in SAP. As
                {{ auth()->user()->roleLabel() }} you handle the
                {{ implode(' and ', array_map(fn ($stage) => $stage === 1 ? 'first' : 'second', auth()->user()->approvesStages())) }} approval. Review each form exactly
                as it was filled, then approve it or return it for correction.
            </p>
        </div>
    </div>

    <h2 class="section-title">Awaiting your approval ({{ $pending->count() }})</h2>

    @if ($pending->isEmpty())
        <div class="empty">Nothing is waiting for your approval right now.</div>
    @else
        <table class="list">
            <thead>
                <tr>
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
    @endif

    <h2 class="section-title">Recently reviewed</h2>
    @if ($recent->isEmpty())
        <div class="empty">No forms have been reviewed yet.</div>
    @else
        <table class="list">
            <thead>
                <tr>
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
    @endif
@endsection
