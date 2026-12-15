{{--
    The owner's patient profile (client mock, owner panel). Left: jump list. Middle: photo, ID,
    alerts, QR, every action in one bar, all sections with their Show / Public / Family / Carer /
    Doctor ticks (saved as soon as they change). Right: Access & Permissions, Document Repository,
    Care Notes, Incident Reports and "Send to". Data: PatientProfileController::show().
--}}
@extends('medixa.layouts.app')

@section('title', $patient->full_name)

@include('medixa.patients._styles')
@include('medixa.patients.sections._assets')

@php
    $sectionIcons = [
        'details' => 'i-user', 'communication' => 'i-chat', 'medications' => 'i-pill',
        'emergency_contacts' => 'i-phone', 'allergies' => 'i-star', 'personal_care' => 'i-hands',
        'diagnosis' => 'i-clip', 'red_alerts' => 'i-warn', 'high_risk' => 'i-heart',
    ];
    $jump = [
        ['details', 'Profile Details', 'i-info', ''],
        ['red_alerts', 'Red Alerts', 'i-warn', 'ic-red'],
        ['high_risk', 'High Risk Conditions', 'i-heart', 'ic-red'],
        ['communication', 'Communication', 'i-chat', ''],
        ['medications', 'Medications', 'i-pill', ''],
        ['emergency_contacts', 'Emergency Contacts', 'i-phone', ''],
        ['allergies', 'Allergies', 'i-star', ''],
        ['personal_care', 'Personal Care', 'i-hands', ''],
        ['diagnosis', 'Diagnosis', 'i-clip', ''],
    ];
    $dob = $patient->date_of_birth;
    $photoExpires = $patient->photo_expires_at ?? null;
    $photoExpired = $photoExpires && $photoExpires->isPast();
    $statusLabel = config('medixa.statuses.'.$patient->status, $patient->status);
    $notesUrl = route('medixa.patients.notes.index', $patient);
    $sendErrors = $errors->getBag('send');
    $preview = \App\Services\Medixa\SectionEntries::PREVIEW;
    $notePerms = app(\App\Services\Medixa\SectionPermissions::class);
    $canAddNotes = $notePerms->canAddNotes(auth()->user(), $patient);
@endphp

@section('owner_page')
<div class="mxo-profile">
    {{-- Jump list --}}
    <nav class="mxo-card mxo-snav" aria-label="Profile sections">
        <a href="#profile" class="is-active"><span class="ic"><svg width="18" height="18" aria-hidden="true"><use href="#i-user"/></svg></span>Patient Profile</a>
        @foreach ($jump as [$key, $label, $icon, $tone])
            @if (isset($sections[$key]))
                <a href="#sec-{{ $key }}" data-open-row="{{ $key }}"><span class="ic {{ $tone }}"><svg width="19" height="19" aria-hidden="true"><use href="#{{ $icon }}"/></svg></span>{{ $label }}</a>
            @endif
        @endforeach
        <a href="#care-notes"><span class="ic"><svg width="18" height="18" aria-hidden="true"><use href="#i-cal"/></svg></span>Care Notes</a>
        <a href="#incidents"><span class="ic ic-red"><svg width="19" height="19" aria-hidden="true"><use href="#i-warn"/></svg></span>Incident Reports</a>
        <a href="#documents"><span class="ic"><svg width="19" height="19" aria-hidden="true"><use href="#i-folder"/></svg></span>Documents</a>
        <a href="#access"><span class="ic"><svg width="20" height="20" aria-hidden="true"><use href="#i-users"/></svg></span>Access &amp; Permissions</a>
        @if ($hasIdCard)
            <a href="{{ route('medixa.devices.card', $patient) }}" target="_blank" rel="noopener"><span class="ic"><svg width="19" height="19" aria-hidden="true"><use href="#i-idcard"/></svg></span>ID Card / Print</a>
        @endif
    </nav>

    <div class="mxo-main">
        {{-- Photo, ID, facts, alerts, QR and actions --}}
        <section class="mxo-card mxo-hero" id="profile" aria-label="{{ $patient->full_name }}">
            <div class="mxo-hero-top">
                <div class="mxo-photo">
                    @include('medixa.patients._avatar', ['patient' => $patient, 'size' => 156])
                    <form method="post" action="{{ route('medixa.patients.photo.update', $patient) }}" enctype="multipart/form-data" data-photo-form>
                        @csrf
                        <label><svg width="14" height="14" aria-hidden="true"><use href="#i-camfill"/></svg>{{ $patient->photo_path ? 'Update Photo' : 'Add Photo' }}<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label>
                        <noscript><button type="submit" class="mxo-btn" style="position:absolute;top:6px;left:6px">Upload</button></noscript>
                    </form>
                </div>

                <div class="mxo-ident">
                    <h1>{{ $patient->full_name }}</h1>
                    <span class="mxo-idchip">Patient ID: <b>{{ $displayId }}</b></span>
                    @if ($patient->status !== 'active' || ! $patient->id_active)
                        <span class="mxo-statchip">{{ $patient->id_active ? $statusLabel : 'ID inactive' }}</span>
                    @endif
                    <ul class="mxo-facts">
                        <li><svg width="18" height="18" aria-hidden="true"><use href="#i-cal"/></svg><span><b>DOB:</b> {{ $dob ? $dob->format('j M Y').' ('.$dob->age.' years)' : 'Not set' }}</span></li>
                        <li><svg width="18" height="18" aria-hidden="true"><use href="#i-pin"/></svg><span><b>Address:</b> {{ $address !== '' ? $address : 'Not set' }}</span></li>
                        <li><svg width="18" height="18" aria-hidden="true"><use href="#i-camera"/></svg><span><b>Photo Expiry:</b>
                            @if ($photoExpires)
                                <span @class(['is-warn' => $photoExpired])>{{ $photoExpires->format('j M Y') }}{{ $photoExpired ? ' (expired)' : '' }}</span>
                            @else
                                {{ $patient->photo_path ? 'Not set' : 'No photo' }}
                            @endif
                        </span></li>
                    </ul>
                </div>

                <div class="mxo-alerts">
                    @foreach ($alerts as $key => $box)
                        @php
                            $lines = array_merge(
                                array_map(fn ($item) => $item['title'], $box['items']),
                                array_map(fn ($value) => $value['label'].': '.$value['value'], $box['fields']),
                            );
                        @endphp
                        <a href="#sec-{{ $key }}" data-open-row="{{ $key }}" class="mxo-abox mxo-abox-{{ $box['tone'] }}">
                            <svg width="28" height="28" aria-hidden="true" style="color:{{ $box['tone'] === 'red' ? '#D3272F' : '#F2A21D' }}"><use href="#{{ $box['tone'] === 'red' ? 'i-warn' : 'i-heart' }}"/></svg>
                            <div>
                                <h3>{{ $box['label'] }}</h3>
                                @if ($lines === [])
                                    <p>None recorded.</p>
                                @else
                                    <ul>
                                        @foreach (array_slice($lines, 0, 2) as $line)<li title="{{ $line }}">{{ $line }}</li>@endforeach
                                        @if (count($lines) > 2)<li class="mxo-more">+ {{ count($lines) - 2 }} more</li>@endif
                                    </ul>
                                @endif
                            </div>
                            <svg class="chev" width="12" height="12" aria-hidden="true"><use href="#i-right"/></svg>
                        </a>
                    @endforeach
                </div>

                <div class="mxo-qr">
                    @if ($hasQr)
                        <img src="{{ route('medixa.devices.qr', [$patient, 'size' => 280]) }}" alt="QR code for {{ $patient->full_name }}'s scan page" width="92" height="92">
                    @endif
                    <a href="{{ $qrLink }}" class="mxo-qr-link" target="_blank" rel="noopener" title="{{ $qrLink }}"><svg width="20" height="20" aria-hidden="true"><use href="#i-link"/></svg>{{ preg_replace('#^https?://#', '', $qrLink) }}</a>
                </div>
            </div>

            <div class="mxo-actions" role="toolbar" aria-label="Patient actions">
                <a href="{{ route('medixa.patients.edit', $patient) }}" class="mxo-btn mxo-btn-primary"><svg width="15" height="15" aria-hidden="true"><use href="#i-edit"/></svg>Edit Profile</a>
                @if ($hasIdCard)
                    <a href="{{ route('medixa.devices.card', $patient) }}" class="mxo-btn" target="_blank" rel="noopener"><svg width="16" height="16" aria-hidden="true"><use href="#i-print"/></svg>Print ID Card (Duplex)</a>
                @endif
                <button type="button" class="mxo-btn" data-copy-link="{{ $qrLink }}"><svg width="15" height="15" aria-hidden="true"><use href="#i-link"/></svg>Copy Patient Link</button>
                @if ($hasPin)
                    <a href="{{ route('medixa.patients.pin.edit', $patient) }}" class="mxo-btn"><svg width="15" height="15" aria-hidden="true"><use href="#i-lock"/></svg>PIN Settings</a>
                @endif
                <span class="mxo-actions-status" role="status" aria-live="polite" data-copy-status></span>
                <button type="button" class="mxo-btn mxo-push" data-expand-all><svg width="13" height="13" aria-hidden="true"><use href="#i-down"/></svg>Expand All</button>
                <button type="button" class="mxo-btn" data-collapse-all><svg width="13" height="13" aria-hidden="true"><use href="#i-up"/></svg>Collapse All</button>
            </div>
        </section>

        {{-- Sections with their ticks --}}
        <section class="mxo-card mxo-secs" aria-label="Profile sections">
            @foreach ($sections as $key => $s)
                @php
                    $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null;
                    $label = $s['def']['label'] ?? $key;
                @endphp
                <div @class(['mxo-srow', 'is-hidden' => ! $s['visible']]) id="sec-{{ $key }}" data-srow="{{ $key }}">
                    <div class="mxo-srow-head">
                        <span class="mxo-srow-ic {{ $tone ? 'ic-'.$tone : '' }}"><svg width="24" height="24" aria-hidden="true"><use href="#{{ $sectionIcons[$key] ?? 'i-clip' }}"/></svg></span>
                        <button type="button" class="mxo-srow-title" data-row-toggle aria-expanded="false" aria-controls="srow-body-{{ $key }}">
                            <strong>{{ $label }}@if ($s['is_list'])<span class="mxo-count"> ({{ count($s['items']) }})</span>@endif @if ($tone) <em>(Edit)</em>@endif<span class="mxo-hidden-note" data-hidden-badge @if ($s['visible']) hidden @endif> · Hidden</span></strong>
                            @if (! empty($s['def']['description']))<small>{{ $s['def']['description'] }}</small>@endif
                        </button>
                        <div class="mxo-srow-ticks">
                            <form method="post" action="{{ route('medixa.patients.settings.update', $patient) }}" data-ticks-form>
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="rows[{{ $key }}]" value="1">
                                <span class="mxo-row-status" role="status" aria-live="polite"></span>
                                <label class="mxo-showlbl">Show
                                    <span class="mxo-switch"><input type="checkbox" name="ticks[{{ $key }}][show]" value="1" @checked($s['ticks']['show']) aria-label="Show {{ $label }} (off = hidden from all users)" data-show-tick><span></span></span>
                                </label>
                                <span class="mxo-sep" aria-hidden="true"></span>
                                @foreach ($audiences as $tick => $audience)
                                    <label class="mxo-tick"><input type="checkbox" name="ticks[{{ $key }}][{{ $tick }}]" value="1" @checked($s['ticks'][$tick]) aria-label="{{ $label }}: {{ $audience }}">{{ $audience }}</label>
                                @endforeach
                                <button type="submit" class="mxo-btn" data-nojs-save style="height:24px">Save</button>
                            </form>
                            <button type="button" class="mxo-chev" data-row-toggle aria-expanded="false" aria-controls="srow-body-{{ $key }}" aria-label="Open {{ $label }}"><svg width="16" height="16" aria-hidden="true"><use href="#i-down"/></svg></button>
                        </div>
                    </div>
                    <div class="mxo-srow-body" id="srow-body-{{ $key }}" hidden>
                        @php
                            $entryFields = $s['def']['items']['fields'] ?? [];
                            $ownFields = array_values(array_filter((array) ($s['def']['fields'] ?? []), fn ($f) => ($f['type'] ?? 'text') !== 'files'));
                            $itemLabel = $s['def']['items']['label'] ?? 'Entry';
                            $more = count($s['entries']) - \App\Services\Medixa\SectionEntries::PREVIEW;
                        @endphp
                        @if ($entryFields !== [])
                            @if ($s['entries'] === [])
                                <p class="mx-entries-empty">Nothing recorded yet.</p>
                            @else
                                <div class="mx-entries">
                                    @foreach (array_slice($s['entries'], 0, \App\Services\Medixa\SectionEntries::PREVIEW) as $entry)
                                        @include('medixa.patients.sections._entry', ['key' => $key, 'entry' => $entry, 'fields' => $entryFields, 'canEdit' => $s['can_edit'], 'returnTo' => '', 'itemLabel' => $itemLabel])
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @if ($ownFields !== [])
                            <div class="mx-section-fields">
                                <dl>
                                    @foreach ($ownFields as $field)
                                        @php
                                            $value = $s['data'][$field['name']] ?? null;
                                            $type = $field['type'] ?? 'text';
                                            $shown = $type === 'boolean' ? ($value === null ? null : ($value ? 'Yes' : 'No')) : \App\Services\Medixa\SectionPresenter::display($type, $value);
                                        @endphp
                                        <dt>{{ $field['label'] }}</dt>
                                        <dd>{{ $shown ?? '—' }}</dd>
                                    @endforeach
                                </dl>
                            </div>
                        @endif
                        <div class="mx-srow-foot">
                            @if ($s['can_edit'] && $entryFields !== [])
                                <a href="{{ route('medixa.patients.sections.edit', [$patient, $key]) }}" class="mxo-btn mxo-btn-primary" data-entry-add="{{ $key }}"><svg width="12" height="12" aria-hidden="true"><use href="#i-plus"/></svg>Add {{ strtolower($itemLabel) }}</a>
                            @endif
                            @if ($s['can_edit'] && $ownFields !== [])
                                <a href="{{ route('medixa.patients.sections.edit', [$patient, $key]) }}" @class(['mxo-btn', 'mxo-btn-primary' => $entryFields === []]) data-fields-open="{{ $key }}"><svg width="13" height="13" aria-hidden="true"><use href="#i-edit"/></svg>{{ $entryFields === [] ? 'Edit '.strtolower($label) : 'Edit '.strtolower($label).' details' }}</a>
                            @endif
                            @if ($entryFields !== [] && $more > 0)
                                <a href="{{ route('medixa.patients.sections.entries.index', [$patient, $key]) }}" class="mx-entries-more">+ {{ $more }} more</a>
                            @endif
                            @if ($s['can_edit'] && $s['has_data'])
                                <form method="post" action="{{ route('medixa.patients.sections.destroy', [$patient, $key]) }}" data-confirm="Clear all of {{ $label }}? Every entry and value is deleted.">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="mxo-btn">Clear all</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </section>
    </div>

    {{-- Add / edit pop-ups of every section --}}
    @foreach ($sections as $key => $s)
        @if ($s['can_edit'])
            @include('medixa.patients.sections._modals', ['key' => $key, 'def' => $s['def'], 'data' => $s['data'], 'returnTo' => ''])
        @endif
    @endforeach
    {{-- Care note / incident pop-up (add, and edit for the author or owner) --}}
    @include('medixa.care-notes._modal', ['returnTo' => route('medixa.patients.show', $patient)])

    <aside class="mxo-side">
        @include('medixa.patients._access_panel')

        {{-- Document Repository --}}
        <section class="mxo-panel" id="documents" aria-labelledby="documents-title">
            <div class="mxo-panel-head">
                <svg width="22" height="22" aria-hidden="true"><use href="#i-folder"/></svg>
                <h2 id="documents-title">Document Repository <span>(Authenticated Users Only)</span></h2>
            </div>
            @if ($documents === [])
                <p class="mxo-empty">No documents uploaded yet.</p>
            @else
                <div class="mxo-ptable-wrap">
                <table class="mxo-ptable">
                    <thead><tr><th>Document Name</th><th>Upload Date</th><th>Uploaded By</th><th class="c">Actions</th></tr></thead>
                    <tbody>
                    @foreach (array_slice($documents, 0, $preview) as $doc)
                        @php $isImage = str_starts_with((string) $doc['mime'], 'image/'); @endphp
                        <tr>
                            <td><span @class(['mxo-doc', 'img' => $isImage]) title="{{ $doc['name'] }} ({{ $doc['file_name'] }})"><svg width="18" height="18" aria-hidden="true"><use href="#{{ $isImage ? 'i-image' : 'i-pdf' }}"/></svg><span>{{ $doc['name'] }}</span></span></td>
                            <td>{{ $doc['uploaded_at']?->format('d M Y') ?? '–' }}</td>
                            <td class="ellip" style="max-width:90px">{{ $doc['uploaded_by'] ?? '–' }}</td>
                            <td class="r">
                                <a href="{{ $doc['url'] }}" class="mxo-iconbtn dl" aria-label="Download {{ $doc['name'] }}" title="Download"><svg width="16" height="16" aria-hidden="true"><use href="#i-download"/></svg></a>
                                @if ($canUpload)
                                    <form method="post" action="{{ route('medixa.patients.documents.destroy', [$patient, $doc['index']]) }}" style="display:inline" onsubmit="return confirm('Delete {{ e($doc['name']) }}? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="mxo-iconbtn" aria-label="Delete {{ $doc['name'] }}" title="Delete"><svg width="16" height="16" aria-hidden="true"><use href="#i-trash"/></svg></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                @if (count($documents) > $preview)
                    <p class="mxo-panel-more"><a href="{{ route('medixa.patients.documents.index', $patient) }}" class="mx-entries-more">+ {{ count($documents) - $preview }} more</a></p>
                @endif
            @endif
            @if ($canUpload)
                <form class="mxo-upload" method="post" action="{{ route('medixa.patients.documents.store', $patient) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mxo-file">
                        <label>Choose File<input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.txt" data-file-input></label>
                        <span data-file-name>No file chosen</span>
                    </div>
                    <div class="mxo-upload-row">
                        <input type="text" name="name" maxlength="120" placeholder="Document Name" aria-label="Document name" value="{{ old('name') }}">
                        <button type="submit" class="mxo-btn-blue"><svg width="15" height="15" aria-hidden="true"><use href="#i-upload"/></svg>Upload Document</button>
                    </div>
                </form>
            @endif
        </section>

        {{-- Care Notes --}}
        <section class="mxo-panel" id="care-notes" aria-labelledby="notes-title">
            <div class="mxo-panel-head">
                <svg width="20" height="20" aria-hidden="true"><use href="#i-cal"/></svg>
                <h2 id="notes-title">Care Notes <span>(Authenticated Users Only)</span></h2>
                @if ($canAddNotes)
                    <a class="mxo-headbtn" href="{{ $notesUrl }}#add" data-entry-add="note" data-title="Add care note" data-values='{"category":"general"}'><svg width="12" height="12" aria-hidden="true"><use href="#i-plus"/></svg>Add Note</a>
                @endif
            </div>
            @forelse ($notes as $note)
                @include('medixa.patients._note_row', ['note' => $note, 'listUrl' => $notesUrl.'?type=notes', 'canModify' => $notePerms->canModifyNote(auth()->user(), $patient, $note->user_id)])
            @empty
                <p class="mxo-empty">No care notes yet.</p>
            @endforelse
            @if ($notesTotal > $notes->count())
                <p class="mxo-panel-more"><a href="{{ $notesUrl }}?type=notes" class="mx-entries-more">+ {{ $notesTotal - $notes->count() }} more</a></p>
            @endif
        </section>

        {{-- Incident Reports (care notes in the Incident category) --}}
        <section class="mxo-panel" id="incidents" aria-labelledby="incidents-title">
            <div class="mxo-panel-head">
                <svg width="22" height="22" aria-hidden="true"><use href="#i-warn-o"/></svg>
                <h2 id="incidents-title">Incident Reports <span>(Authenticated Users Only)</span></h2>
                @if ($canAddNotes)
                    <a class="mxo-headbtn" href="{{ $notesUrl }}?category=incident#add" data-entry-add="note" data-title="New incident report" data-values='{"category":"incident"}'><svg width="12" height="12" aria-hidden="true"><use href="#i-plus"/></svg>New Incident</a>
                @endif
            </div>
            @forelse ($incidents as $note)
                @include('medixa.patients._note_row', ['note' => $note, 'listUrl' => $notesUrl.'?type=incident', 'canModify' => $notePerms->canModifyNote(auth()->user(), $patient, $note->user_id)])
            @empty
                <p class="mxo-empty">No incidents reported.</p>
            @endforelse
            @if ($incidentsTotal > $incidents->count())
                <p class="mxo-panel-more"><a href="{{ $notesUrl }}?type=incident" class="mx-entries-more">+ {{ $incidentsTotal - $incidents->count() }} more</a></p>
            @endif
        </section>

        {{-- Send to --}}
        @if (Route::has('medixa.patients.send'))
            <details class="mxo-send" id="send" @if ($sendErrors->any()) open @endif>
                <summary class="mxo-sendbtn"><svg width="20" height="20" aria-hidden="true"><use href="#i-send"/></svg>Send to<svg width="16" height="16" aria-hidden="true"><use href="#i-down"/></svg></summary>
                <form method="post" action="{{ route('medixa.patients.send', $patient) }}" class="mxo-panel mxo-send-form">
                    @csrf
                    <p class="mxo-hint" style="margin-top:0">Email a link to {{ $patient->first_name }}'s profile. Users get the full profile (after signing in); any other email address gets the public link, which shows only the sections ticked Public.</p>
                    @if ($sendErrors->any())
                        <div class="mx-errors" role="alert"><ul>@foreach ($sendErrors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                    @endif
                    @if ($recipients->isNotEmpty())
                        <div class="mx-field">
                            <label for="send-user">One of {{ $patient->first_name }}'s users</label>
                            <select id="send-user" name="user_id" data-send-user>
                                <option value="">Choose…</option>
                                @foreach ($recipients as $r)
                                    <option value="{{ $r['id'] }}" @selected((string) old('user_id') === (string) $r['id'])>{{ $r['name'] }} ({{ $r['role'] ?? 'User' }}) – {{ $r['email'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <p class="mxo-or"><span>or</span></p>
                    @endif
                    <div class="mx-field">
                        <label for="send-email">Email address</label>
                        <input type="email" id="send-email" name="email" value="{{ old('email') }}" maxlength="255" data-send-email>
                    </div>
                    <div class="mx-field">
                        <label for="send-message">Message (optional)</label>
                        <textarea id="send-message" name="message" maxlength="1000" rows="3">{{ old('message') }}</textarea>
                    </div>
                    <button type="submit" class="mxo-btn-blue"><svg width="15" height="15" aria-hidden="true"><use href="#i-send"/></svg>Send link</button>
                </form>
            </details>
        @endif
    </aside>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.documentElement.classList.add('js');
        document.querySelectorAll('[data-nojs-save]').forEach(function (b) { b.hidden = true; });

        // Photo: upload as soon as a file is chosen.
        var photoForm = document.querySelector('[data-photo-form]');
        if (photoForm) {
            photoForm.querySelector('input[type=file]').addEventListener('change', function () {
                if (this.files && this.files.length) { photoForm.submit(); }
            });
        }

        // Document upload: show the chosen file name.
        var fileInput = document.querySelector('[data-file-input]');
        if (fileInput) {
            fileInput.addEventListener('change', function () {
                document.querySelector('[data-file-name]').textContent = this.files.length ? this.files[0].name : 'No file chosen';
            });
        }

        // Section rows: open / close, Expand All, Collapse All, jump links open their row.
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-srow]'));
        function setOpen(row, open) {
            row.classList.toggle('is-open', open);
            row.querySelectorAll('[data-row-toggle]').forEach(function (b) { b.setAttribute('aria-expanded', open ? 'true' : 'false'); });
            var body = row.querySelector('.mxo-srow-body');
            if (body) { body.hidden = !open; }
        }
        rows.forEach(function (row) {
            row.querySelectorAll('[data-row-toggle]').forEach(function (b) {
                b.addEventListener('click', function () { setOpen(row, !row.classList.contains('is-open')); });
            });
        });
        var expand = document.querySelector('[data-expand-all]');
        var collapse = document.querySelector('[data-collapse-all]');
        if (expand) { expand.addEventListener('click', function () { rows.forEach(function (r) { setOpen(r, true); }); }); }
        if (collapse) { collapse.addEventListener('click', function () { rows.forEach(function (r) { setOpen(r, false); }); }); }
        // A jump link (or an alert box) opens only its own section and closes the others.
        function openOnly(key, scroll) {
            var row = document.querySelector('[data-srow="' + key + '"]');
            if (!row) { return; }
            rows.forEach(function (r) { setOpen(r, r === row); });
            // The jump list highlights the open section (also after a save returns with #sec-key).
            var item = document.querySelector('.mxo-snav a[data-open-row="' + key + '"]');
            if (item) {
                document.querySelectorAll('.mxo-snav a').forEach(function (x) { x.classList.remove('is-active'); });
                item.classList.add('is-active');
            }
            if (scroll) { row.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
        }
        document.querySelectorAll('[data-open-row]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                var key = link.getAttribute('data-open-row');
                history.replaceState(null, '', '#sec-' + key);
                openOnly(key, true);
            });
        });
        function openFromHash() {
            var m = /^#sec-(.+)$/.exec(location.hash);
            if (m) { openOnly(m[1], true); }
        }
        window.addEventListener('hashchange', openFromHash);
        openFromHash();

        // Jump list: highlight the item that was clicked.
        var jump = document.querySelectorAll('.mxo-snav a[href^="#"]');
        jump.forEach(function (a) {
            a.addEventListener('click', function () {
                jump.forEach(function (x) { x.classList.remove('is-active'); });
                a.classList.add('is-active');
            });
        });

        // Copy patient link.
        var copy = document.querySelector('[data-copy-link]');
        var copyStatus = document.querySelector('[data-copy-status]');
        if (copy) {
            copy.addEventListener('click', function () {
                var link = copy.getAttribute('data-copy-link');
                function done(msg) { if (copyStatus) { copyStatus.textContent = msg; } }
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(link).then(function () { done('Link copied.'); }, function () { window.prompt('Copy the patient link:', link); });
                } else {
                    window.prompt('Copy the patient link:', link);
                }
            });
        }

        // Section ticks: save each row as soon as a box changes (same request as Section settings).
        document.querySelectorAll('[data-ticks-form]').forEach(function (form) {
            var row = form.closest('[data-srow]');
            var status = form.querySelector('.mxo-row-status');
            form.addEventListener('change', function () {
                status.classList.remove('is-error');
                status.textContent = 'Saving…';
                fetch(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                }).then(function (res) {
                    if (!res.ok) { throw new Error(res.status); }
                    status.textContent = 'Saved';
                    setTimeout(function () { if (status.textContent === 'Saved') { status.textContent = ''; } }, 2000);
                    var shown = form.querySelector('[data-show-tick]').checked;
                    row.classList.toggle('is-hidden', !shown);
                    var badge = row.querySelector('[data-hidden-badge]');
                    if (badge) { badge.hidden = shown; }
                }).catch(function () {
                    status.classList.add('is-error');
                    status.textContent = 'Not saved – try again';
                });
            });
        });

        // Access & Permissions: role / Edit Profile save as soon as they change.
        document.querySelectorAll('[data-autosave]').forEach(function (el) {
            el.addEventListener('change', function () {
                var form = document.getElementById(el.getAttribute('form'));
                if (form) { form.requestSubmit ? form.requestSubmit() : form.submit(); }
            });
        });
        var pick = document.querySelector('[data-access-pick]');
        if (pick) {
            pick.addEventListener('change', function () {
                var option = pick.options[pick.selectedIndex];
                if (!option || !option.value) { return; }
                if (option.dataset.role) { document.getElementById('access-user-role').value = option.dataset.role; }
                document.getElementById('access-user-edit').checked = option.dataset.edit === '1';
            });
        }

        // Send to: choosing a user clears the email field and the other way round.
        var sendUser = document.querySelector('[data-send-user]');
        var sendEmail = document.querySelector('[data-send-email]');
        if (sendUser && sendEmail) {
            sendUser.addEventListener('change', function () { if (sendUser.value) { sendEmail.value = ''; } });
            sendEmail.addEventListener('input', function () { if (sendEmail.value) { sendUser.value = ''; } });
        }
    })();
</script>
@endpush
