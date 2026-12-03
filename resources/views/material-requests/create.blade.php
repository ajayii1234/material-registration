@extends('layouts.app')

@section('title', 'New material form')

@section('content')
    <div class="page-head">
        <div>
            <h1>New material registration</h1>
            <p class="muted">Complete the form below. On submission it goes to the first approver, then to a second approver before IT registers it in SAP.</p>
        </div>
        <a href="{{ route('requests.index') }}" class="button ghost">Cancel</a>
    </div>

    <form method="POST" action="{{ route('requests.store') }}">
        @csrf

        @include('partials.material-form', ['readonly' => false, 'material' => null])

        <div class="submit-bar">
            <p class="muted">All fields are optional. Selected plants, material types and storage locations will be shown exactly as chosen to both approvers. Material ID may be left empty — IT enters it when registering the material in SAP.</p>
            <button type="submit" class="button primary">Submit for approval</button>
        </div>
    </form>
@endsection
