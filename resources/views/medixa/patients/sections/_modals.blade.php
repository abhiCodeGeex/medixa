{{--
    Pop-ups of one section: add / edit an entry (one form; the Edit buttons fill it in) and, when
    the section has its own fields, edit those. After a failed save the page comes back with the
    pop-up open, the typed values and the errors (session entry_modal / fields_modal).
    Expects $patient, $key, $def, $data (section data), $returnTo (URL to come back to).
--}}
@php
    $entryFields = $def['items']['fields'] ?? [];
    $ownFields = array_values(array_filter((array) ($def['fields'] ?? []), fn ($f) => ($f['type'] ?? 'text') !== 'files'));
    $itemLabel = $def['items']['label'] ?? 'Entry';
    $entryOpen = session('entry_modal');
    $entryOpen = is_array($entryOpen) && ($entryOpen['section'] ?? null) === $key ? $entryOpen : null;
    $entryErrors = $entryOpen ? $errors->getBag('entry') : new \Illuminate\Support\MessageBag;
    $fieldsOpen = session('fields_modal') === $key;
    $fieldsErrors = $fieldsOpen ? $errors->getBag('fields') : new \Illuminate\Support\MessageBag;
    $isEditOpen = $entryOpen && ($entryOpen['entry'] ?? 'new') !== 'new';
    $storeUrl = route('medixa.patients.sections.entries.store', [$patient, $key]);
    $entryAction = $isEditOpen ? route('medixa.patients.sections.entries.update', [$patient, $key, $entryOpen['entry']]) : $storeUrl;
@endphp

@if ($entryFields !== [])
    <dialog class="mx-modal" id="entry-modal-{{ $key }}" aria-labelledby="entry-modal-{{ $key }}-title"
            data-entry-modal="{{ $key }}" data-store-url="{{ $storeUrl }}"
            data-add-title="Add {{ strtolower($itemLabel) }}" data-edit-title="Edit {{ strtolower($itemLabel) }}"
            @if ($entryOpen) data-open-on-load @endif>
        <form method="post" action="{{ $entryAction }}" class="mx-modal-form" novalidate>
            @csrf
            <input type="hidden" name="_method" value="{{ $isEditOpen ? 'PUT' : 'POST' }}" data-entry-method>
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
            <div class="mx-modal-head">
                <h2 id="entry-modal-{{ $key }}-title" data-entry-title>{{ $isEditOpen ? 'Edit' : 'Add' }} {{ strtolower($itemLabel) }}</h2>
                <button type="button" class="mx-modal-x" data-modal-close aria-label="Close">&times;</button>
            </div>
            <p class="mx-modal-sub">{{ $def['label'] }} · {{ $patient->full_name }}</p>
            @if ($entryErrors->has('entry'))
                <div class="mx-errors" role="alert">{{ $entryErrors->first('entry') }}</div>
            @endif
            <div class="mx-modal-grid">
                @foreach ($entryFields as $field)
                    <div @class(['mx-field', 'mx-field-wide' => in_array($field['type'] ?? 'text', ['textarea', 'boolean'], true)])>
                        @include('medixa.patients.sections._field', [
                            'field' => $field,
                            'name' => $field['name'],
                            'id' => 'e-'.$key.'-'.$field['name'],
                            'value' => $entryOpen ? old($field['name']) : null,
                            'error' => $entryErrors->first($field['name']),
                        ])
                    </div>
                @endforeach
            </div>
            <div class="mx-modal-foot">
                <button type="button" class="mx-btn mx-btn-soft" data-modal-close>Cancel</button>
                <button type="submit" class="mx-btn mx-btn-primary">Save {{ strtolower($itemLabel) }}</button>
            </div>
        </form>
    </dialog>
@endif

@if ($ownFields !== [])
    <dialog class="mx-modal" id="fields-modal-{{ $key }}" aria-labelledby="fields-modal-{{ $key }}-title" @if ($fieldsOpen) data-open-on-load @endif>
        <form method="post" action="{{ route('medixa.patients.sections.fields.update', [$patient, $key]) }}" class="mx-modal-form" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" name="return_to" value="{{ $returnTo }}">
            <div class="mx-modal-head">
                <h2 id="fields-modal-{{ $key }}-title">{{ $entryFields === [] ? 'Edit '.strtolower($def['label']) : $def['label'].' details' }}</h2>
                <button type="button" class="mx-modal-x" data-modal-close aria-label="Close">&times;</button>
            </div>
            <p class="mx-modal-sub">{{ $patient->full_name }}</p>
            <div class="mx-modal-grid">
                @foreach ($ownFields as $field)
                    <div @class(['mx-field', 'mx-field-wide' => in_array($field['type'] ?? 'text', ['textarea', 'boolean'], true)])>
                        @include('medixa.patients.sections._field', [
                            'field' => $field,
                            'name' => $field['name'],
                            'id' => 'f-'.$key.'-'.$field['name'],
                            'value' => $fieldsOpen ? old($field['name']) : ($data[$field['name']] ?? null),
                            'error' => $fieldsErrors->first($field['name']),
                        ])
                    </div>
                @endforeach
            </div>
            <div class="mx-modal-foot">
                <button type="button" class="mx-btn mx-btn-soft" data-modal-close>Cancel</button>
                <button type="submit" class="mx-btn mx-btn-primary">Save</button>
            </div>
        </form>
    </dialog>
@endif
