@extends('layouts.app')

@section('title', 'Review material form')

@section('content')
    <div class="page-head">
        <div>
            <h1>Review material form</h1>
            <p class="muted">
                MR-{{ str_pad((string) $material->id, 5, '0', STR_PAD_LEFT) }} · submitted by
                {{ $material->preparer?->name ?? '—' }}
                @if ($material->preparer?->email) · {{ $material->preparer->email }} @endif
                @if ($material->preparer?->department) · {{ $material->preparer->department }} @endif
                on {{ optional($material->submitted_at)->format('d M Y, H:i') }}
            </p>
        </div>
        <div class="head-actions">
            <span class="badge {{ $material->statusClass() }}">{{ $material->statusLabel() }}</span>
            <a href="{{ route('approvals.index') }}" class="button ghost">Back to queue</a>
        </div>
    </div>

    @if ($material->isRegistered())
        <div class="alert-success">
            <strong>Registered in SAP.</strong>
            Material ID <span class="mono">{{ $material->material_id }}</span> ·
            code <span class="mono">{{ $material->sap_code }}</span> ·
            registered by {{ $material->approver?->name ?? 'IT' }}
            @if ($material->approver?->email) · {{ $material->approver->email }} @endif
            @if ($material->approver?->department) · {{ $material->approver->department }} @endif
            on {{ optional($material->approved_at)->format('d M Y, H:i') }}.
        </div>
    @elseif ($material->isApproved())
        <div class="alert-success">
            <strong>Both approvals complete.</strong>
            The form is now waiting for IT to register the material in SAP.
        </div>
    @elseif ($material->isRejected())
        <div class="alert-note">
            <strong>Returned for correction by {{ $material->reviewer?->name }}
                ({{ optional($material->rejected_at)->format('d M Y, H:i') }}):</strong>
            <p>{{ $material->rejection_reason }}</p>
            <p class="muted">The preparer must resubmit before it can be reviewed again.</p>
        </div>
    @endif

    <div class="meta-grid">
        <div>
            <span class="meta-label">Submitted by</span>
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
            <span class="mono">{{ $material->material_id ?: '— (entered by IT)' }}</span>
        </div>
        <div>
            <span class="meta-label">SAP code</span>
            <span class="mono">{{ $material->sap_code ?: '—' }}</span>
        </div>
    </div>

    @include('partials.material-form', ['readonly' => true, 'material' => $material])

    @if ($material->isPending() && ! $material->canBeApprovedBy(auth()->user()))
        <div class="alert-note">
            <strong>Waiting for the {{ $material->approvalStage() === 1 ? 'first' : 'second' }} approver.</strong>
            This stage belongs to the {{ $material->approvalStage() === 1 ? 'first' : 'second' }} approver, so you
            cannot act on it.
        </div>
    @endif

    @if ($material->canBeApprovedBy(auth()->user()))
        <section class="decision">
            <h2>{{ $material->approvalStage() === 1 ? 'First approval' : 'Second approval' }}</h2>

            <div class="decision-grid">
                <form method="POST" action="{{ route('approvals.approve', $material) }}" class="decision-card">
                    @csrf
                    <h3>{{ $material->approvalStage() === 1 ? 'Give first approval' : 'Give second approval' }}</h3>
                    @if ($material->approvalStage() === 1)
                        <p class="muted">
                            Confirming sends the form to the second approval. IT registers it in SAP only after both
                            approvals.
                        </p>
                    @else
                        <p class="muted">
                            First approved by {{ $material->firstApprover?->name }}. Confirming completes the
                            approvals and sends the form to IT for SAP registration.
                        </p>
                    @endif
                    <button type="submit" class="button primary">Approve</button>
                </form>

                <form method="POST" action="{{ route('approvals.reject', $material) }}" class="decision-card decision-card-warn">
                    @csrf
                    <h3>Reject &amp; send back</h3>
                    <p class="muted">The form returns to {{ $material->preparer?->name }} with your comment, so the corrections can be made.</p>
                    <div class="field">
                        <label for="comment">What must be corrected?</label>
                        <textarea id="comment" name="comment" rows="3" required>{{ old('comment') }}</textarea>
                    </div>
                    <button type="submit" class="button warn">Reject &amp; return to preparer</button>
                </form>
            </div>
        </section>
    @endif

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
                    @if ($review->comment)
                        <p class="timeline-note">{{ $review->comment }}</p>
                    @endif
                </li>
            @empty
                <li class="muted">No history yet.</li>
            @endforelse
        </ol>
    </section>
@endsection
