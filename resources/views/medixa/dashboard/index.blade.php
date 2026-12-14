@extends('medixa.layouts.app')

@section('title', 'Dashboard')
@section('subheading', $greeting.', '.$firstName.'.')

@php
    $createUrl = Route::has('medixa.patients.create') ? route('medixa.patients.create') : url('/care/patients/create');
    $indexUrl = Route::has('medixa.patients.index') ? route('medixa.patients.index') : url('/care/patients');
    $statuses = (array) config('medixa.statuses', []);
    $idTypes = (array) config('medixa.id_types', []);
@endphp

@section('header_actions')
    @if (auth()->user()->isCareOwner())
        <a href="{{ $createUrl }}" class="mx-btn mx-btn-primary">Add patient</a>
    @endif
@endsection

@push('styles')
<style>
    .mx-dash-stats { margin-bottom: 18px; }
    .mx-search { display: flex; gap: 12px; align-items: center; }
    .mx-search input { flex: 1; border: 1px solid var(--mx-line); border-radius: 10px; padding: 11px 14px; font: inherit; color: var(--mx-navy); }
    .mx-list-head { display: flex; justify-content: space-between; align-items: baseline; margin: 26px 0 12px; }
    .mx-list-head h2 { margin: 0; font-size: 22px; }
    .mx-p-name { font-weight: 700; font-size: 16px; }
    .mx-p-sub { font-size: 13px; margin-top: 3px; color: var(--mx-blue); }
    .mx-p-sub.is-warn { color: var(--mx-warn); }
    .mx-p-sub.is-muted { color: var(--mx-muted); }
    .mx-p-main { flex: 1 1 220px; min-width: 0; }
    .mx-p-seen { flex: 0 1 220px; font-size: 14px; }
    .mx-empty { text-align: center; padding: 40px 24px; }
</style>
@endpush

@section('content')
    <div class="mx-grid-3 mx-dash-stats">
        <div class="mx-stat"><strong>{{ $patientCount }}</strong><span>Patients</span></div>
        <div class="mx-stat"><strong>{{ $activeIds }}</strong><span>Active IDs</span></div>
        <div class="mx-stat"><strong>{{ $notesToday }}</strong><span>Notes today</span></div>
    </div>

    {{-- Owners search from the Patient Search bar at the top of every page. --}}
    @unless (auth()->user()->isCareOwner())
    <form method="get" action="{{ route('medixa.dashboard') }}" class="mx-card mx-search" role="search">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search patients..." aria-label="Search patients">
        <button type="submit" class="mx-btn mx-btn-soft">Search</button>
    </form>
    @endunless

    <div class="mx-list-head">
        <h2>Patients</h2>
        @if ($patientCount > 0)
            <a href="{{ $indexUrl }}">View all</a>
        @endif
    </div>

    @if ($patientCount === 0)
        <div class="mx-card mx-empty">
            <h2>No patients yet</h2>
            @if (auth()->user()->isCareOwner())
                <p class="mx-muted">Add a patient to create their secure profile and ID.</p>
                <a href="{{ $createUrl }}" class="mx-btn mx-btn-primary">Add patient</a>
            @else
                <p class="mx-muted">Patients your owner assigns to you will appear here.</p>
            @endif
        </div>
    @elseif ($patients->isEmpty())
        <div class="mx-card mx-empty">
            <p class="mx-muted">No patients match "{{ $search }}".</p>
            <a href="{{ route('medixa.dashboard') }}" class="mx-btn mx-btn-soft mx-btn-sm">Clear search</a>
        </div>
    @else
        @foreach ($patients as $patient)
            @php
                $showUrl = Route::has('medixa.patients.show') ? route('medixa.patients.show', $patient) : url('/care/patients/'.$patient->id);
                $statusClass = match ($patient->status) { 'needs_attention' => 'is-warn', 'inactive' => 'is-muted', default => '' };
            @endphp
            <div class="mx-row">
                @include('medixa.patients._avatar', ['patient' => $patient, 'size' => 44])
                <div class="mx-p-main">
                    <div class="mx-p-name">{{ $patient->full_name }}</div>
                    <div class="mx-p-sub {{ $statusClass }}">
                        {{ $statuses[$patient->status] ?? ucfirst((string) $patient->status) }}
                        @if ($patient->id_type) &bull; {{ $idTypes[$patient->id_type] ?? $patient->id_type }} @endif
                    </div>
                </div>
                <div class="mx-p-seen mx-muted">
                    Last accessed: {{ $patient->last_accessed_at ? $patient->last_accessed_at->diffForHumans() : 'Never' }}
                </div>
                <a href="{{ $showUrl }}" class="mx-btn mx-btn-soft mx-btn-sm">View profile</a>
            </div>
        @endforeach
    @endif
@endsection
