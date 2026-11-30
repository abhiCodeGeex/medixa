{{-- One care note. Expects $note, $categories, optional $showParticipant, $canEditNotes, $canDeleteNotes, $participant. --}}
<article class="mx-note">
    <div class="mx-note-head">
        <strong>{{ $note->author?->name ?? 'Former user' }}</strong>
        <span class="mx-badge">{{ $categories[$note->category] ?? ucfirst((string) $note->category) }}</span>
        @if (! empty($showParticipant) && $note->participant)
            <span>on <a href="{{ route('medixa.participants.notes.index', $note->participant) }}">{{ $note->participant->full_name }}</a></span>
        @endif
        <time class="mx-muted" datetime="{{ $note->created_at?->toIso8601String() }}" title="{{ $note->created_at?->format('j M Y, g:i a') }}">
            {{ $note->created_at?->format('j M Y, g:i a') }} ({{ $note->created_at?->diffForHumans() }})
        </time>
    </div>
    <div class="mx-note-body">{!! nl2br(e($note->body)) !!}</div>
    @if ((! empty($canEditNotes) || ! empty($canDeleteNotes)) && ! empty($participant))
        <div class="mx-note-actions">
            @if (! empty($canEditNotes))
                <a href="{{ route('medixa.participants.notes.edit', [$participant, $note]) }}" class="mx-btn mx-btn-soft mx-btn-sm">Edit note</a>
            @endif
            @if (! empty($canDeleteNotes))
                <form method="post" action="{{ route('medixa.participants.notes.destroy', [$participant, $note]) }}"
                      onsubmit="return confirm('Delete this care note? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Delete note</button>
                </form>
            @endif
        </div>
    @endif
</article>
