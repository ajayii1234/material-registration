@extends('layouts.app')

@section('title', 'SAP registration')

@section('content')
    <div class="page-head">
        <div>
            <h1>SAP registration</h1>
            <p class="muted">
                These forms completed both approvals. Register the material in SAP, then enter the material ID and
                SAP code so everyone can see the registration succeeded.
            </p>
        </div>
    </div>

    <h2 class="section-title">Waiting for SAP registration ({{ $awaiting->count() }})</h2>

    @if ($awaiting->isEmpty())
        <div class="empty">No approved form is waiting for SAP registration.</div>
    @else
        <table class="list">
            <thead>
                <tr>
                    <th>Form</th>
                    <th>Prepared by</th>
                    <th>Approvals</th>
                    <th>Approved</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($awaiting as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->short_text }}</strong>
                            <span class="sub">MR-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }} · {{ $item->description }}</span>
                        </td>
                        <td>@include('partials.person', ['person' => $item->preparer])</td>
                        <td>
                            {{ $item->firstApprover?->name ?? '—' }}
                            <span class="sub">then {{ $item->secondApprover?->name ?? '—' }}</span>
                        </td>
                        <td>{{ optional($item->second_approved_at)->format('d M Y, H:i') }}</td>
                        <td class="actions">
                            <a href="{{ route('registration.show', $item) }}" class="button small primary">Register in SAP</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="section-title">Recently registered</h2>
    @if ($registered->isEmpty())
        <div class="empty">No material has been registered in SAP yet.</div>
    @else
        <table class="list">
            <thead>
                <tr>
                    <th>Form</th>
                    <th>Prepared by</th>
                    <th>Material ID</th>
                    <th>SAP code</th>
                    <th>Registered</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($registered as $item)
                    <tr>
                        <td>
                            <strong>{{ $item->short_text }}</strong>
                            <span class="sub">MR-{{ str_pad((string) $item->id, 5, '0', STR_PAD_LEFT) }}</span>
                        </td>
                        <td>@include('partials.person', ['person' => $item->preparer])</td>
                        <td class="mono">{{ $item->material_id ?: '—' }}</td>
                        <td class="mono">{{ $item->sap_code ?: '—' }}</td>
                        <td>{{ optional($item->approved_at)->format('d M Y, H:i') }}</td>
                        <td class="actions"><a href="{{ route('registration.show', $item) }}">View</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
