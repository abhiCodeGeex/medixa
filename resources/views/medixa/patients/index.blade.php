@extends('medixa.layouts.app')

@section('title', 'Patients')
@section('subheading', $isOwner ? 'Your patients' : 'Patients assigned to you')

@section('header_actions')
    @if ($isOwner)
        <a href="{{ route('medixa.patients.create') }}" class="mx-btn mx-btn-primary">Add patient</a>
    @endif
@endsection

@push('styles')
<style>
    .mx-search { display: flex; gap: 10px; margin-bottom: 18px; }
    .mx-search .mx-field { flex: 1; margin: 0; }
    .mx-prow-name { font-weight: 700; font-size: 17px; }
    .mx-prow-meta { font-size: 14px; margin-top: 3px; }
    .mx-prow-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .mx-prow-right { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
    .mx-alert-chips { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; padding: 0; list-style: none; }
    .mx-alert-chip { display: inline-block; font-size: 12px; font-weight: 700; padding: 3px 10px; border-radius: 999px; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .mx-alert-chip-red { background: #FDECEC; color: #b42318; border: 1px solid #F7C7C3; }
    .mx-alert-chip-orange { background: #FEF0E1; color: #b45309; border: 1px solid #F9D3A8; }
    .mx-sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .mx-alert-chip-more { background: #EEF2F5; color: var(--mx-muted); }
</style>
@endpush

@section('content')
@unless ($isOwner) {{-- owners use the Patient Search bar at the top --}}
<form method="get" action="{{ route('medixa.patients.index') }}" class="mx-search" role="search">
    <div class="mx-field">
        <input type="search" name="q" value="{{ $q }}" placeholder="Search by name" aria-label="Search by name">
    </div>
    <button type="submit" class="mx-btn mx-btn-soft">Search</button>
</form>
@endunless

@forelse ($patients as $patient)
    @php
        $badge = ['active' => 'mx-badge-ok', 'needs_attention' => 'mx-badge-warn'][$patient->status] ?? 'mx-badge-muted';
    @endphp
    <div class="mx-row">
        <div class="mx-prow-left">
        @include('medixa.patients._avatar', ['patient' => $patient, 'size' => 44])
        <div>
            <div class="mx-prow-name">{{ $patient->full_name }}</div>
            <div class="mx-prow-meta">
                <span class="mx-badge {{ $badge }}">{{ config('medixa.statuses.'.$patient->status, $patient->status) }}</span>
                • {{ config('medixa.id_types.'.$patient->id_type, $patient->id_type) }}
            </div>
            <div class="mx-prow-meta mx-muted">Last accessed: {{ $patient->last_accessed_at?->diffForHumans() ?? 'Never' }}</div>
            @php
                // Red Alerts first, then High Risk Health Conditions; at most 3 chips, then "+N more".
                $chips = [];
                foreach ($alerts[$patient->id] ?? [] as $tone => $lines) {
                    foreach ($lines as $line) { $chips[] = [$tone, $line]; }
                }
                $more = max(0, count($chips) - 3);
            @endphp
            @if ($chips !== [])
                <ul class="mx-alert-chips" aria-label="Alerts">
                    @foreach (array_slice($chips, 0, 3) as [$tone, $line])
                        <li class="mx-alert-chip mx-alert-chip-{{ $tone }}" title="{{ $tone === 'red' ? 'Red alert' : 'High risk' }}: {{ $line }}">
                            <span class="mx-sr-only">{{ $tone === 'red' ? 'Red alert:' : 'High risk:' }}</span> {{ \Illuminate\Support\Str::limit($line, 40) }}</li>
                    @endforeach
                    @if ($more > 0)
                        <li class="mx-alert-chip mx-alert-chip-more">+{{ $more }} more</li>
                    @endif
                </ul>
            @endif
        </div>
        </div>
        <div class="mx-prow-right">
            @if ($isOwner)
                <span class="mx-muted" style="font-size:13px;">{{ $patient->users_count }} {{ \Illuminate\Support\Str::plural('user', $patient->users_count) }}</span>
            @endif
            <a href="{{ route('medixa.patients.show', $patient) }}" class="mx-btn mx-btn-soft mx-btn-sm">View profile</a>
        </div>
    </div>
@empty
    <div class="mx-card">
        @if ($q !== '')
            <p>No patients match "{{ $q }}".</p>
        @elseif ($isOwner)
            <p>You haven't added any patients yet.</p>
            <a href="{{ route('medixa.patients.create') }}" class="mx-btn mx-btn-primary">Add patient</a>
        @else
            <p>No patients have been assigned to you yet. Your owner assigns them on their Users page.</p>
        @endif
    </div>
@endforelse

{{ $patients->links('medixa.partials.pagination') }}
@endsection
