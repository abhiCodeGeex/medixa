{{--
    One entry of a list section: its values, when it was added (and changed) and, for editors,
    Edit (opens the section's pop-up filled in) and Delete.
    Expects $patient, $key, $entry (SectionEntries::sorted), $fields, $canEdit, $returnTo, $itemLabel.
--}}
@php
    $title = null;
    $rows = [];
    foreach ($fields as $field) {
        $display = \App\Services\Medixa\SectionPresenter::display($field['type'] ?? 'text', $entry['values'][$field['name']] ?? null);
        if ($display === null) { continue; }
        if ($title === null) { $title = $display; } else { $rows[] = [$field['label'], $display]; }
    }
    $formValues = [];
    foreach ($fields as $field) {
        $v = $entry['values'][$field['name']] ?? null;
        $formValues[$field['name']] = ($field['type'] ?? 'text') === 'boolean' ? (bool) $v : (is_scalar($v) ? (string) $v : '');
    }
    $tz = config('app.timezone');
@endphp
<article class="mx-entry" id="entry-{{ $entry['id'] }}">
    <div class="mx-entry-main">
        <h4 class="mx-entry-title">{{ $title ?? $itemLabel }}</h4>
        @foreach ($rows as [$label, $value])
            <div class="mx-entry-row"><span>{{ $label }}:</span> {{ $value }}</div>
        @endforeach
        <p class="mx-entry-meta">
            Added {{ $entry['created_at']?->copy()->setTimezone($tz)->format('j M Y, g:i a') ?? '–' }}@if ($entry['by']) by {{ $entry['by'] }}@endif
            @if ($entry['updated_at']) · edited {{ $entry['updated_at']->copy()->setTimezone($tz)->format('j M Y, g:i a') }}@endif
        </p>
    </div>
    @if ($canEdit)
        <div class="mx-entry-actions">
            <a href="{{ route('medixa.patients.sections.edit', [$patient, $key]) }}" class="mxo-iconbtn mx-entry-edit"
               data-entry-edit="{{ $key }}"
               data-action="{{ route('medixa.patients.sections.entries.update', [$patient, $key, $entry['id']]) }}"
               data-values="{{ json_encode($formValues) }}"
               aria-label="Edit {{ $title ?? $itemLabel }}" title="Edit"><svg width="15" height="15" aria-hidden="true"><use href="#i-edit"/></svg></a>
            <form method="post" action="{{ route('medixa.patients.sections.entries.destroy', [$patient, $key, $entry['id']]) }}"
                  data-confirm="Delete {{ strtolower($itemLabel) }} “{{ $title ?? $itemLabel }}”? This cannot be undone.">
                @csrf
                @method('DELETE')
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <button type="submit" class="mxo-iconbtn" aria-label="Delete {{ $title ?? $itemLabel }}" title="Delete"><svg width="15" height="15" aria-hidden="true"><use href="#i-trash"/></svg></button>
            </form>
        </div>
    @endif
</article>
