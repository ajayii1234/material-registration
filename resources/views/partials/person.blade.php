@php
    $person = $person ?? null;
    $time = $time ?? null;
    $fallback = $fallback ?? '—';
    $showDepartment = $showDepartment ?? true;
@endphp

@if ($person)
    <span>{{ $person->name }}</span>
    <small class="sub">{{ $person->email }}</small>
    @if ($showDepartment)
        <small class="sub">{{ $person->department ?: 'Department not set' }}</small>
    @endif
    @if ($time)
        <small class="sub">{{ $time->format('d M Y, H:i') }}</small>
    @endif
@else
    <span>{{ $fallback }}</span>
@endif
