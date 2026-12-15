@extends('medixa.layouts.app')

@section('title', 'Care notes')
@section('subheading', $patient->full_name)

@section('header_actions')
    <a href="{{ Route::has('medixa.patients.show') ? route('medixa.patients.show', $patient) : url('/care/patients/'.$patient->id) }}" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@push('styles')
    @include('medixa.care-notes.partials.styles')
    <style>
        .mx-note-filters { display: grid; grid-template-columns: minmax(180px, 2fr) minmax(150px, 1fr) minmax(140px, 1fr) minmax(140px, 1fr) auto; gap: 10px; align-items: end; }
        .mx-note-filters .mx-field { margin: 0; }
        .mx-note-filters .mx-field label { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: #5B6B7C; }
        .mx-note-filter-actions { display: flex; gap: 6px; }
        @media (max-width: 900px) { .mx-note-filters { grid-template-columns: 1fr 1fr; } .mx-note-filters .mx-field:first-child { grid-column: 1 / -1; } }
    </style>
@endpush

@section('content')
    @if ($canAdd)
        <form method="post" action="{{ route('medixa.patients.notes.store', $patient) }}" class="mx-card" id="add">
            @csrf
            <h2>Add a note</h2>
            <div class="mx-field">
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(old('category', in_array(request('category'), array_keys($categories), true) ? request('category') : (in_array(request('type'), array_keys($categories), true) ? request('type') : 'general')) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mx-field">
                <label for="body">Note</label>
                <textarea id="body" name="body" maxlength="5000" required rows="5">{{ old('body') }}</textarea>
            </div>
            <button type="submit" class="mx-btn mx-btn-primary">Save note</button>
        </form>
    @endif

    <form method="get" class="mx-card mx-note-filters" aria-label="Filter notes">
        <div class="mx-field">
            <label for="nf-q">Search</label>
            <input type="search" id="nf-q" name="q" value="{{ $filters['q'] }}" placeholder="Any text in the note">
        </div>
        <div class="mx-field">
            <label for="nf-type">Type</label>
            <select id="nf-type" name="type">
                <option value="">All notes</option>
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($filters['type'] === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mx-field">
            <label for="nf-from">Added from</label>
            <input type="date" id="nf-from" name="from" value="{{ $filters['from'] }}">
        </div>
        <div class="mx-field">
            <label for="nf-to">Added to</label>
            <input type="date" id="nf-to" name="to" value="{{ $filters['to'] }}">
        </div>
        <div class="mx-note-filter-actions">
            <button type="submit" class="mx-btn mx-btn-primary">Filter</button>
            @if ($filtered)<a href="{{ route('medixa.patients.notes.index', $patient) }}" class="mx-btn mx-btn-soft">Clear</a>@endif
        </div>
    </form>

    <div class="mx-card">
        <h2>{{ $filters['type'] === 'incident' ? 'Incident reports' : 'Notes' }}</h2>
        @if ($notes->total() > 0)
            <p class="mx-muted" style="margin:-6px 0 10px;font-size:14px;">@if ($filtered){{ $notes->total() }} of {{ $total }} match. @endif Newest first.</p>
        @endif
        @forelse ($notes as $note)
            @include('medixa.care-notes.partials.note', ['note' => $note, 'categories' => $categories, 'patient' => $patient, 'returnTo' => request()->fullUrl(), 'canEditNotes' => $isOwner || (int) $note->user_id === (int) auth()->id(), 'canDeleteNotes' => $isOwner || (int) $note->user_id === (int) auth()->id()])
        @empty
            <p class="mx-muted">{{ $filtered ? 'No notes match these filters.' : 'No care notes yet.' }}</p>
        @endforelse
        {{ $notes->links('medixa.partials.pagination') }}
    </div>

    {{-- Edit pop-up; a change comes back to this list (same filters and page). --}}
    @include('medixa.care-notes._modal', ['returnTo' => request()->fullUrl()])
    @include('medixa.patients.sections._assets')
@endsection
