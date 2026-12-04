@extends('layouts.app')

@section('title', 'Material form')

@section('content')
    <div class="page-head">
        <div>
            <h1>Material registration form</h1>
            <p class="muted">MR-{{ str_pad((string) $material->id, 5, '0', STR_PAD_LEFT) }}</p>
        </div>
        <div class="head-actions">
            <span class="badge {{ $material->statusClass() }}">{{ $material->statusLabel() }}</span>
            <a href="{{ route('requests.index') }}" class="button ghost">Back to my forms</a>
        </div>
    </div>

    @if ($material->isRegistered())
        <div class="alert-success">
            <strong>Registered in SAP.</strong>
            Material ID <span class="mono">{{ $material->material_id }}</span> ·
            code <span class="mono">{{ $material->sap_code }}</span> was entered by
            {{ $material->approver?->name ?? 'IT' }}
            @if ($material->approver?->email) · {{ $material->approver->email }} @endif
            @if ($material->approver?->department) · {{ $material->approver->department }} @endif
            on {{ optional($material->approved_at)->format('d M Y, H:i') }}.
        </div>
    @elseif ($material->isApproved())
        <div class="alert-success">
            <strong>Approved by both approvers.</strong>
            The form is now with IT, who will register the material in SAP and enter the material ID and SAP code.
        </div>
    @elseif ($material->isRejected())
        <div class="alert-note">
            <strong>Returned for correction by {{ $material->reviewer?->name ?? 'the approver' }}
                ({{ optional($material->rejected_at)->format('d M Y, H:i') }}):</strong>
            <p>{{ $material->rejection_reason }}</p>
            <a href="{{ route('requests.edit', $material) }}" class="button primary small">Make corrections</a>
        </div>
    @else
        <div class="alert-info">
            <strong>Waiting for approval.</strong> This form was submitted on
            {{ optional($material->submitted_at)->format('d M Y, H:i') }} and needs two approvals before IT
            registers it in SAP. It is currently waiting for the
            {{ $material->approvalStage() === 2 ? 'second' : 'first' }} approver.
        </div>
    @endif

    <div class="meta-grid">
        <div>
            <span class="meta-label">Prepared by</span>
            @include('partials.person', [
                'person' => $material->preparer,
                'time' => $material->submitted_at,
            ])
        </div>
        <div>
            <span class="meta-label">First approval</span>
            @include('partials.person', [
                'person' => $material->firstApprover,
                'time' => $material->first_approved_at,
            ])
        </div>
        <div>
            <span class="meta-label">Second approval</span>
            @include('partials.person', [
                'person' => $material->secondApprover,
                'time' => $material->second_approved_at,
            ])
        </div>
        <div>
            <span class="meta-label">Material ID</span>
            <span class="mono">{{ $material->material_id ?: '—' }}</span>
        </div>
        <div>
            <span class="meta-label">SAP code</span>
            <span class="mono">{{ $material->sap_code ?: '—' }}</span>
        </div>
    </div>

    @include('partials.material-form', ['readonly' => true, 'material' => $material])

    <section class="history">
        <h2>History</h2>
        <ol class="timeline">
            @forelse ($material->reviews as $review)
                <li>
                    <strong>{{ $review->actionLabel() }}</strong>
                    @include('partials.person', [
                        'person' => $review->user,
                        'time' => $review->created_at,
                        'fallback' => 'System',
                    ])
                    @if ($review->comment && in_array($review->action, [
                        \App\Models\MaterialRequestReview::ACTION_REJECTED,
                        \App\Models\MaterialRequestReview::ACTION_REGISTERED,
                    ], true))
                        <p class="timeline-note">{{ $review->comment }}</p>
                    @endif
                </li>
            @empty
                <li class="muted">No history yet.</li>
            @endforelse
        </ol>
    </section>
@endsection
