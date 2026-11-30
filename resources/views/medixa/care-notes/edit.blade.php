@extends('medixa.layouts.app')

@section('title', 'Edit care note')
@section('subheading', $participant->full_name)

@section('header_actions')
    <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-btn mx-btn-soft">Back to care notes</a>
@endsection

@section('content')
    <form method="post" action="{{ route('medixa.participants.notes.update', [$participant, $note]) }}" class="mx-card">
        @csrf
        @method('PUT')
        <p class="mx-muted" style="font-size:13px;">
            Written by {{ $note->author?->name ?? 'Former user' }} on {{ $note->created_at?->format('j M Y, g:i a') }}.
        </p>
        <div class="mx-field">
            <label for="category">Category</label>
            <select id="category" name="category" required>
                @foreach ($categories as $value => $label)
                    <option value="{{ $value }}" @selected(old('category', $note->category) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="mx-field">
            <label for="body">Note</label>
            <textarea id="body" name="body" maxlength="5000" required rows="6">{{ old('body', $note->body) }}</textarea>
        </div>
        <button type="submit" class="mx-btn mx-btn-primary">Update note</button>
    </form>
@endsection
