@extends('medixa.layouts.app')

@section('title', 'Participants')
@section('subheading', 'Profiles you have access to')

@section('header_actions')
    <a href="{{ route('medixa.participants.create') }}" class="mx-btn mx-btn-primary">Add participant</a>
@endsection

@push('styles')
<style>
    .mx-search { display: flex; gap: 10px; margin-bottom: 18px; }
    .mx-search .mx-field { flex: 1; margin: 0; }
    .mx-prow-name { font-weight: 700; font-size: 17px; }
    .mx-prow-meta { font-size: 14px; margin-top: 3px; }
    .mx-prow-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
    .mx-prow-right { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
</style>
@endpush

@section('content')
<form method="get" action="{{ route('medixa.participants.index') }}" class="mx-search" role="search">
    <div class="mx-field">
        <input type="search" name="q" value="{{ $q }}" placeholder="Search by name" aria-label="Search by name">
    </div>
    <button type="submit" class="mx-btn mx-btn-soft">Search</button>
</form>

@forelse ($participants as $participant)
    @php
        $badge = ['active' => 'mx-badge-ok', 'needs_attention' => 'mx-badge-warn'][$participant->status] ?? 'mx-badge-muted';
        $access = $roles[$participant->id] ?? null;
    @endphp
    <div class="mx-row">
        <div class="mx-prow-left">
        @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 44])
        <div>
            <div class="mx-prow-name">{{ $participant->full_name }}</div>
            <div class="mx-prow-meta">
                <span class="mx-badge {{ $badge }}">{{ config('medixa.statuses.'.$participant->status, $participant->status) }}</span>
                • {{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}
            </div>
            <div class="mx-prow-meta mx-muted">Last accessed: {{ $participant->last_accessed_at?->diffForHumans() ?? 'Never' }}</div>
        </div>
        </div>
        <div class="mx-prow-right">
            @if ($access)
                <span class="mx-muted" style="font-size:13px;">Your role: {{ \App\Services\Medixa\Roles::describe($access['role'], $access['can_edit']) }}</span>
            @endif
            <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft mx-btn-sm">View profile</a>
        </div>
    </div>
@empty
    <div class="mx-card">
        @if ($q !== '')
            <p>No participants match "{{ $q }}".</p>
        @else
            <p>You don't have access to any participants yet.</p>
            <a href="{{ route('medixa.participants.create') }}" class="mx-btn mx-btn-primary">Add participant</a>
        @endif
    </div>
@endforelse

{{ $participants->links('medixa.partials.pagination') }}
@endsection
