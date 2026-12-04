@extends('layouts.app')

@section('title', 'Register in SAP')

@section('content')
    <div class="page-head">
        <div>
            <h1>Register material in SAP</h1>
            <p class="muted">
                MR-{{ str_pad((string) $material->id, 5, '0', STR_PAD_LEFT) }} · prepared by
                {{ $material->preparer?->name ?? '—' }}
                @if ($material->preparer?->email) · {{ $material->preparer->email }} @endif
                @if ($material->preparer?->department) · {{ $material->preparer->department }} @endif
                on {{ optional($material->submitted_at)->format('d M Y, H:i') }}
            </p>
        </div>
        <div class="head-actions">
            <span class="badge {{ $material->statusClass() }}">{{ $material->statusLabel() }}</span>
            <a href="{{ route('registration.index') }}" class="button ghost">Back to queue</a>
        </div>
    </div>

    @if ($material->isRegistered())
        <div class="alert-success">
            <strong>Registered in SAP.</strong>
            Material ID <span class="mono">{{ $material->material_id }}</span> ·
            code <span class="mono">{{ $material->sap_code }}</span> ·
            by {{ $material->approver?->name ?? 'IT' }}
            @if ($material->approver?->email) · {{ $material->approver->email }} @endif
            @if ($material->approver?->department) · {{ $material->approver->department }} @endif
            on {{ optional($material->approved_at)->format('d M Y, H:i') }}.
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
    </div>

    @include('partials.material-form', ['readonly' => true, 'material' => $material])

    @if ($material->isApproved())
        <section class="decision">
            <h2>Register in SAP</h2>

            <form method="POST" action="{{ route('registration.store', $material) }}" class="decision-card">
                @csrf
                <p class="muted">
                    Both approvals are complete. Enter the material ID and SAP material code created for this
                    material. The material ID cannot be left empty at this step.
                </p>

                <div class="field">
                    <label for="material_id">Material ID</label>
                    <input id="material_id" type="text" name="material_id" value="{{ old('material_id', $material->material_id) }}" placeholder="e.g. MAT-000123" required>
                </div>

                <div class="field">
                    <label for="sap_code">SAP material code</label>
                    <input id="sap_code" type="text" name="sap_code" value="{{ old('sap_code') }}" placeholder="e.g. 000000000012345678" required>
                </div>

                <button type="submit" class="button primary">Save SAP registration</button>
            </form>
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
