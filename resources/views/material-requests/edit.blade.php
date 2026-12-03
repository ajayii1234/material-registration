@extends('layouts.app')

@section('title', 'Correct material form')

@section('content')
    <div class="page-head">
        <div>
            <h1>Correct and resubmit</h1>
            <p class="muted">Adjust the details below and resubmit. The form goes back to the approvers and both approvals must be given again.</p>
        </div>
        <a href="{{ route('requests.show', $material) }}" class="button ghost">Cancel</a>
    </div>

    @if ($material->rejection_reason)
        <div class="alert-note">
            <strong>Returned for correction:</strong> {{ $material->rejection_reason }}
        </div>
    @endif

    <form method="POST" action="{{ route('requests.update', $material) }}">
        @csrf
        @method('PUT')

        @include('partials.material-form', ['readonly' => false, 'material' => $material])

        <div class="submit-bar">
            <div class="field inline-field">
                <label for="resubmission_note">Note to approver (optional)</label>
                <input id="resubmission_note" type="text" name="resubmission_note" value="{{ old('resubmission_note') }}" placeholder="What was corrected?">
            </div>
            <button type="submit" class="button primary">Save corrections &amp; resubmit</button>
        </div>
    </form>
@endsection
