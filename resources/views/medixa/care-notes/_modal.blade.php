{{--
    Add / edit pop-up for care notes and incident reports (same form; an incident is a note in the
    Incident category). Opened by [data-entry-add="note"] / [data-entry-edit="note"] buttons (script in
    medixa.patients.sections._assets). After a failed save it opens again with the errors and the
    typed text (session note_modal = "new" or the note id).
    Expects $patient, $returnTo (the page to come back to).
--}}
@php
    $noteOpen = session('note_modal');
    $noteErrors = $noteOpen ? $errors->getBag('note') : new \Illuminate\Support\MessageBag;
    $noteEdit = $noteOpen && $noteOpen !== 'new' && ctype_digit((string) $noteOpen);
    $noteStore = route('medixa.patients.notes.store', $patient);
    $noteCategories = \App\Http\Controllers\Medixa\CareNoteController::CATEGORIES;
    $noteCategory = $noteOpen ? old('category', 'general') : 'general';
@endphp
<dialog class="mx-modal" id="note-modal" aria-labelledby="note-modal-title"
        data-entry-modal="note" data-store-url="{{ $noteStore }}" data-add-title="Add care note" data-edit-title="Edit care note"
        @if ($noteOpen) data-open-on-load @endif>
    <form method="post" action="{{ $noteEdit ? route('medixa.patients.notes.update', [$patient, (int) $noteOpen]) : $noteStore }}" class="mx-modal-form" novalidate>
        @csrf
        <input type="hidden" name="_method" value="{{ $noteEdit ? 'PUT' : 'POST' }}" data-entry-method>
        <input type="hidden" name="modal" value="1">
        <input type="hidden" name="return_to" value="{{ $returnTo }}">
        <div class="mx-modal-head">
            <h2 id="note-modal-title" data-entry-title>{{ $noteEdit ? 'Edit care note' : ($noteCategory === 'incident' ? 'New incident report' : 'Add care note') }}</h2>
            <button type="button" class="mx-modal-x" data-modal-close aria-label="Close">&times;</button>
        </div>
        <p class="mx-modal-sub">{{ $patient->full_name }}</p>
        <div class="mx-modal-grid">
            <div class="mx-field mx-field-wide">
                <label for="note-category">Category</label>
                <select id="note-category" name="category" required data-entry-field="category">
                    @foreach ($noteCategories as $value => $label)
                        <option value="{{ $value }}" @selected($noteCategory === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($noteErrors->has('category'))<p class="mx-entry-error">{{ $noteErrors->first('category') }}</p>@endif
            </div>
            <div class="mx-field mx-field-wide">
                <label for="note-body">Note <span aria-hidden="true">*</span></label>
                <textarea id="note-body" name="body" maxlength="5000" rows="6" required data-entry-field="body">{{ $noteOpen ? old('body') : '' }}</textarea>
                @if ($noteErrors->has('body'))<p class="mx-entry-error">{{ $noteErrors->first('body') }}</p>@endif
            </div>
        </div>
        <div class="mx-modal-foot">
            <button type="button" class="mx-btn mx-btn-soft" data-modal-close>Cancel</button>
            <button type="submit" class="mx-btn mx-btn-primary">Save note</button>
        </div>
    </form>
</dialog>
