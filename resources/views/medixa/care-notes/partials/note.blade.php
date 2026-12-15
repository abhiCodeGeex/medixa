{{-- One care note. Expects $note, $categories, optional $showPatient, $canEditNotes, $canDeleteNotes, $patient. --}}
<article class="mx-note">
    <div class="mx-note-head">
        <strong>{{ $note->author?->name ?? 'Former user' }}</strong>
        <span class="mx-badge">{{ $categories[$note->category] ?? ucfirst((string) $note->category) }}</span>
        @if (! empty($showPatient) && $note->patient)
            <span>on <a href="{{ route('medixa.patients.notes.index', $note->patient) }}">{{ $note->patient->full_name }}</a></span>
        @endif
        <time class="mx-muted" datetime="{{ $note->created_at?->toIso8601String() }}" title="{{ $note->created_at?->format('j M Y, g:i a') }}">
            {{ $note->created_at?->format('j M Y, g:i a') }} ({{ $note->created_at?->diffForHumans() }})
        </time>
    </div>
    <div class="mx-note-body">{!! nl2br(e($note->body)) !!}</div>
    @if ((! empty($canEditNotes) || ! empty($canDeleteNotes)) && ! empty($patient))
        <div class="mx-note-actions">
            @if (! empty($canEditNotes))
                <a href="{{ route('medixa.patients.notes.edit', [$patient, $note]) }}" class="mx-btn mx-btn-soft mx-btn-sm"
                   data-entry-edit="note" data-action="{{ route('medixa.patients.notes.update', [$patient, $note]) }}"
                   data-values="{{ json_encode(['category' => $note->category, 'body' => $note->body]) }}"
                   data-title="{{ $note->category === 'incident' ? 'Edit incident report' : 'Edit care note' }}">Edit note</a>
            @endif
            @if (! empty($canDeleteNotes))
                <form method="post" action="{{ route('medixa.patients.notes.destroy', [$patient, $note]) }}"
                      onsubmit="return confirm('Delete this care note? This cannot be undone.');">
                    @csrf
                    @method('DELETE')
                    @if (! empty($returnTo))<input type="hidden" name="return_to" value="{{ $returnTo }}">@endif
                    <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">Delete note</button>
                </form>
            @endif
        </div>
    @endif
</article>
