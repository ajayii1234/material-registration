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

    @include('partials.list-search', [
        'action' => route('registration.index'),
        'search' => $search,
        'placeholder' => 'Form number, description, material ID, SAP code, preparer name or email…',
    ])

    <details class="collapsible" id="awaiting" open>
        <summary>
            <span>Waiting for SAP registration ({{ $awaiting->total() }})</span>
            <span class="summary-hint">Latest first · click to hide</span>
        </summary>

        <div class="collapsible-body">
            @if ($awaiting->isEmpty())
                <div class="empty">
                    {{ $search !== '' ? 'No waiting form matches your search.' : 'No approved form is waiting for SAP registration.' }}
                </div>
            @else
                <table class="list">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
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
                                <td class="col-index">{{ $awaiting->firstItem() + $loop->index }}</td>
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

                <p class="pager-info">
                    Showing {{ $awaiting->firstItem() }}–{{ $awaiting->lastItem() }} of {{ $awaiting->total() }} forms
                </p>
                {{ $awaiting->links('pagination.simple') }}
            @endif
        </div>
    </details>

    <details class="collapsible" id="registered" open>
        <summary>
            <span>Recently registered ({{ $registered->total() }})</span>
            <span class="summary-hint">Latest first · click to hide</span>
        </summary>

        <div class="collapsible-body">
            @if ($registered->isEmpty())
                <div class="empty">
                    {{ $search !== '' ? 'No registered form matches your search.' : 'No material has been registered in SAP yet.' }}
                </div>
            @else
                <table class="list">
                    <thead>
                        <tr>
                            <th class="col-index">#</th>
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
                                <td class="col-index">{{ $registered->firstItem() + $loop->index }}</td>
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

                <p class="pager-info">
                    Showing {{ $registered->firstItem() }}–{{ $registered->lastItem() }} of {{ $registered->total() }} forms
                </p>
                {{ $registered->links('pagination.simple') }}
            @endif
        </div>
    </details>
@endsection
