@extends('medixa.layouts.app')

@section('title', 'Care notes')
@section('subheading', $patient->full_name)

@section('header_actions')
    <a href="{{ Route::has('medixa.patients.show') ? route('medixa.patients.show', $patient) : url('/care/patients/'.$patient->id) }}" class="mx-btn mx-btn-soft">Back to patient</a>
@endsection

@push('styles')
    @include('medixa.care-notes.partials.styles')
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
                        <option value="{{ $value }}" @selected(old('category', in_array(request('category'), array_keys($categories), true) ? request('category') : 'general') === $value)>{{ $label }}</option>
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

    <div class="mx-card">
        <h2>Notes</h2>
        @forelse ($notes as $note)
            @include('medixa.care-notes.partials.note', ['note' => $note, 'categories' => $categories, 'patient' => $patient, 'canEditNotes' => $isOwner || (int) $note->user_id === (int) auth()->id(), 'canDeleteNotes' => $isOwner || (int) $note->user_id === (int) auth()->id()])
        @empty
            <p class="mx-muted">No care notes yet.</p>
        @endforelse
        {{ $notes->links('medixa.partials.pagination') }}
    </div>
@endsection
