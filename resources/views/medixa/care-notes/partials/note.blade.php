{{-- One care note. Expects $note, $categories, optional $showParticipant. --}}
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
</article>
