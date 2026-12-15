{{--
    One row of the profile's Care Notes / Incident Reports cards: date, author and text (opens the
    filtered notes list), plus edit (pop-up) and delete for its author or the owner.
    Expects $patient, $note, $listUrl, $canModify.
--}}
@php($isIncident = $note->category === 'incident')
<div class="mxo-note">
    <a class="mxo-note-main" href="{{ $listUrl }}">
        <div>
            <div class="mxo-note-meta">{{ $note->created_at?->format('d M Y g:i A') }}<i>|</i>{{ $note->author?->name ?? 'Former user' }}</div>
            <div class="mxo-note-body">{{ $note->body }}</div>
        </div>
        <svg class="mxo-note-chev" width="16" height="16" aria-hidden="true"><use href="#i-right"/></svg>
    </a>
    @if ($canModify)
        <div class="mxo-note-tools">
            <a href="{{ route('medixa.patients.notes.edit', [$patient, $note]) }}" class="mxo-iconbtn dl"
               data-entry-edit="note" data-action="{{ route('medixa.patients.notes.update', [$patient, $note]) }}"
               data-values="{{ json_encode(['category' => $note->category, 'body' => $note->body]) }}"
               data-title="{{ $isIncident ? 'Edit incident report' : 'Edit care note' }}"
               aria-label="Edit {{ $isIncident ? 'incident report' : 'care note' }} of {{ $note->created_at?->format('j M Y g:i A') }}" title="Edit">
                <svg width="15" height="15" aria-hidden="true"><use href="#i-edit"/></svg>
            </a>
            <form method="post" action="{{ route('medixa.patients.notes.destroy', [$patient, $note]) }}"
                  data-confirm="Delete this {{ $isIncident ? 'incident report' : 'care note' }}? This cannot be undone.">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to" value="{{ route('medixa.patients.show', $patient) }}">
                <button type="submit" class="mxo-iconbtn" aria-label="Delete {{ $isIncident ? 'incident report' : 'care note' }}" title="Delete">
                    <svg width="15" height="15" aria-hidden="true"><use href="#i-trash"/></svg>
                </button>
            </form>
        </div>
    @endif
</div>
