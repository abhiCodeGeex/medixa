@extends('medixa.layouts.app')

@section('title', 'Care notes')
@section('subheading', 'Recent notes for the participants you support.')

@push('styles')
    @include('medixa.care-notes.partials.styles')
@endpush

@section('content')
    @if ($participants->isEmpty())
        <div class="mx-card"><p class="mx-muted">You don't have access to any participant's care notes yet.</p></div>
    @else
        <form method="get" action="{{ route('medixa.care-notes.index') }}" class="mx-card mx-filter">
            <div class="mx-field">
                <label for="participant">Participant</label>
                <select id="participant" name="participant">
                    <option value="">All participants</option>
                    @foreach ($participants as $p)
                        <option value="{{ $p->id }}" @selected($selected === $p->id)>{{ $p->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="mx-btn mx-btn-soft">Filter</button>
            @if ($selected)
                <a href="{{ route('medixa.participants.notes.index', $selected) }}" class="mx-btn mx-btn-primary">Open / add notes</a>
            @endif
        </form>

        <div class="mx-card">
            <h2>Latest notes</h2>
            @forelse ($notes as $note)
                @include('medixa.care-notes.partials.note', ['note' => $note, 'categories' => $categories, 'showParticipant' => true])
            @empty
                <p class="mx-muted">No care notes yet.</p>
            @endforelse
        </div>
    @endif
@endsection
