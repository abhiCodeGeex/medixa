@extends('medixa.layouts.app')

@section('title', $participant->full_name)
@section('subheading', 'Full profile view')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to patient page</a>
@endsection

@include('medixa.participants._styles')

@push('styles')
<style>
    .mx-full { display: grid; grid-template-columns: minmax(0, 1fr) minmax(320px, 420px); gap: 18px; align-items: start; }
    .mx-full-main, .mx-full-side { min-width: 0; }
    .mx-pf { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 20px; align-items: start; }
    .mx-pf-photo { display: flex; flex-direction: column; align-items: center; gap: 8px; }
    .mx-pf-photo form { display: flex; flex-direction: column; align-items: center; gap: 6px; }
    .mx-pf-photo input[type=file] { max-width: 150px; font-size: 12px; }
    .mx-pf-name { font-size: 24px; font-weight: 800; margin: 0 0 6px; }
    .mx-pf-meta { margin: 0; display: grid; grid-template-columns: max-content 1fr; gap: 4px 14px; font-size: 14px; }
    .mx-pf-meta dt { color: var(--mx-muted); }
    .mx-pf-meta dd { margin: 0; font-weight: 600; white-space: pre-line; }
    .mx-pf-qr { text-align: center; font-size: 12px; max-width: 170px; }
    .mx-pf-qr img { width: 140px; height: 140px; display: block; margin: 0 auto 6px; border: 1px solid var(--mx-line); border-radius: 10px; background: #fff; padding: 6px; }
    .mx-pf-qr a { word-break: break-all; }
    .mx-alert-boxes { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 14px; margin-top: 20px; }
    .mx-abox { border-radius: 12px; padding: 14px 16px; border: 1px solid; }
    .mx-abox h3 { margin: 0 0 8px; font-size: 13px; letter-spacing: .05em; text-transform: uppercase; }
    .mx-abox ul { margin: 0; padding-left: 18px; }
    .mx-abox li { margin-bottom: 6px; }
    .mx-abox li small { display: block; font-weight: 400; }
    .mx-abox-red { background: #FEF3F2; border-color: #F7C7C3; color: #912018; }
    .mx-abox-red h3 { color: #b42318; }
    .mx-abox-orange { background: #FFF6ED; border-color: #F9D3A8; color: #7a3d0a; }
    .mx-abox-orange h3 { color: #b45309; }
    .mx-abox-empty { margin: 0; opacity: .75; font-size: 14px; }
    .mx-actionbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .mx-actionbar .mx-spacer { flex: 1 1 auto; }
    .mx-srow { border: 1px solid var(--mx-line); border-radius: 12px; margin-bottom: 10px; background: #fff; }
    .mx-srow.is-hidden { background: #F7F9FB; }
    .mx-srow-head { display: flex; gap: 12px; align-items: center; justify-content: space-between; padding: 10px 14px; flex-wrap: wrap; }
    .mx-srow-toggle { flex: 1 1 260px; display: flex; gap: 10px; align-items: flex-start; text-align: left; background: none; border: 0; padding: 4px 0; font: inherit; color: inherit; cursor: pointer; }
    .mx-srow-toggle:focus-visible { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; border-radius: 6px; }
    .mx-srow-toggle small { display: block; color: var(--mx-muted); font-size: 13px; font-weight: 400; margin-top: 2px; }
    .mx-srow-chev { display: inline-block; transition: transform .15s; color: var(--mx-muted); margin-top: 1px; }
    .mx-srow-toggle[aria-expanded="true"] .mx-srow-chev { transform: rotate(90deg); }
    .mx-srow-red .mx-srow-toggle strong { color: #b42318; }
    .mx-srow-orange .mx-srow-toggle strong { color: #b45309; }
    .mx-srow-ticks { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin: 0; }
    .mx-tick { display: inline-flex; align-items: center; gap: 5px; font-size: 13px; font-weight: 600; margin: 0; cursor: pointer; }
    .mx-tick input { width: 18px; height: 18px; accent-color: var(--mx-blue); cursor: pointer; margin: 0; }
    .mx-srow-status { font-size: 12px; color: var(--mx-muted); min-width: 48px; }
    .mx-srow-status.is-error { color: var(--mx-danger); }
    .mx-srow-body { border-top: 1px solid var(--mx-line); padding: 14px; }
    .mx-srow-body-foot { margin-top: 12px; display: flex; gap: 8px; justify-content: flex-end; }
    .js .mx-srow-ticks [data-ticks-save] { display: none; }
    .mx-switch { position: relative; display: inline-block; width: 44px; height: 24px; margin: 0; }
    .mx-switch input { position: absolute; inset: 0; width: 100% !important; height: 100% !important; margin: 0; opacity: 0; cursor: pointer; z-index: 1; }
    .mx-switch span { position: absolute; inset: 0; border-radius: 999px; background: #C9D8E3; transition: background .15s; }
    .mx-switch span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .mx-switch input:checked + span { background: var(--mx-blue); }
    .mx-switch input:checked + span::after { transform: translateX(20px); }
    .mx-switch input:focus-visible + span { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    .mx-side-list { list-style: none; margin: 0; padding: 0; }
    .mx-side-list li { padding: 10px 0; border-bottom: 1px solid #EEF3F7; }
    .mx-side-list li:last-child { border-bottom: 0; }
    .mx-side-list small { color: var(--mx-muted); }
    .mx-note-body { white-space: pre-line; font-size: 14px; margin-top: 4px; }
    @media (max-width: 1100px) { .mx-full { grid-template-columns: 1fr; } }
    @media (max-width: 700px) {
        .mx-pf { grid-template-columns: 1fr; justify-items: center; text-align: center; }
        .mx-pf-meta { text-align: left; }
        .mx-srow-ticks { width: 100%; }
    }
</style>
@endpush

@section('content')
<div class="mx-full">
    <div class="mx-full-main">
        {{-- Profile --}}
        <div class="mx-card">
            <div class="mx-pf">
                <div class="mx-pf-photo">
                    @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 110])
                    <form method="post" action="{{ route('medixa.participants.photo.update', $participant) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required aria-label="Choose a photo">
                        <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm">{{ $participant->photo_path ? 'Update photo' : 'Add photo' }}</button>
                    </form>
                </div>
                <div>
                    <h2 class="mx-pf-name">{{ $participant->full_name }}</h2>
                    <dl class="mx-pf-meta">
                        <dt>Date of birth</dt>
                        <dd>{{ $participant->date_of_birth ? $participant->date_of_birth->format('j M Y').' (age '.$participant->date_of_birth->age.')' : 'Not set' }}</dd>
                        @if ($address !== '')
                            <dt>Address</dt>
                            <dd>{{ $address }}</dd>
                        @endif
                        <dt>Status</dt>
                        <dd>{{ config('medixa.statuses.'.$participant->status, $participant->status) }}</dd>
                        <dt>ID type</dt>
                        <dd>{{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}@unless ($participant->id_active) <span class="mx-badge mx-badge-muted">Inactive</span>@endunless</dd>
                    </dl>
                </div>
                <div class="mx-pf-qr">
                    @if ($hasQr)
                        <img src="{{ route('medixa.devices.qr', [$participant, 'size' => 280]) }}" alt="QR code for {{ $participant->full_name }}'s scan page" loading="lazy">
                    @endif
                    <a href="{{ $qrLink }}" target="_blank" rel="noopener">{{ $qrLink }}</a>
                </div>
            </div>

            <div class="mx-alert-boxes">
                @foreach ($alerts as $key => $box)
                    <section class="mx-abox mx-abox-{{ $box['tone'] }}" aria-label="{{ $box['label'] }}">
                        <h3>{{ $box['label'] }}</h3>
                        @if ($box['items'] === [] && $box['fields'] === [])
                            <p class="mx-abox-empty">None recorded.</p>
                        @else
                            <ul>
                                @foreach ($box['items'] as $item)
                                    <li><strong>{{ $item['title'] }}</strong>
                                        @foreach ($item['rest'] as $value)<small>{{ $value['label'] }}: {{ $value['value'] }}</small>@endforeach
                                    </li>
                                @endforeach
                                @foreach ($box['fields'] as $value)
                                    <li>{{ $value['label'] }}: <strong>{{ $value['value'] }}</strong></li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>
        </div>

        {{-- All actions --}}
        <div class="mx-card mx-actionbar" role="toolbar" aria-label="Patient actions">
            <a href="{{ route('medixa.participants.edit', $participant) }}" class="mx-btn mx-btn-primary mx-btn-sm">Edit profile</a>
            <a href="{{ route('medixa.participants.settings', $participant) }}" class="mx-btn mx-btn-soft mx-btn-sm">Section settings</a>
            <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-copy-link="{{ $qrLink }}">Copy patient link</button>
            @if ($hasIdCard)
                <a href="{{ route('medixa.devices.card', $participant) }}" class="mx-btn mx-btn-soft mx-btn-sm" target="_blank" rel="noopener">Print ID card</a>
            @endif
            <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-btn mx-btn-soft mx-btn-sm">Care notes</a>
            <span class="mx-spacer"></span>
            <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-expand-all>Expand all</button>
            <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-collapse-all>Collapse all</button>
            <span class="mx-muted" role="status" aria-live="polite" data-copy-status style="font-size:13px;"></span>
        </div>

        {{-- Sections --}}
        <div class="mx-card">
            <div class="mx-sec-head">
                <h2>Profile sections</h2>
                <span class="mx-muted" style="font-size:13px;">Show · {{ implode(' · ', $audiences) }}</span>
            </div>
            <p class="mx-muted mx-sec-desc">Changes to Show and the ticks are saved straight away. Open a section to see its information.</p>

            @foreach ($sections as $key => $s)
                @php $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null; $label = $s['def']['label'] ?? $key; @endphp
                <div @class(['mx-srow', 'is-hidden' => ! $s['visible'], 'mx-srow-'.$tone => $tone]) data-srow="{{ $key }}">
                    <div class="mx-srow-head">
                        <button type="button" class="mx-srow-toggle" aria-expanded="false" aria-controls="srow-body-{{ $key }}">
                            <span class="mx-srow-chev" aria-hidden="true">&#9656;</span>
                            <span>
                                <strong>{{ $label }}</strong>@if ($s['is_list'])<span class="mx-sec-count"> ({{ count($s['items']) }})</span>@endif
                                <span class="mx-badge mx-badge-muted" data-hidden-badge @if ($s['visible']) hidden @endif>Hidden</span>
                                @if (! empty($s['def']['description']))<small>{{ $s['def']['description'] }}</small>@endif
                            </span>
                        </button>
                        <form method="post" action="{{ route('medixa.participants.settings.update', $participant) }}" class="mx-srow-ticks" data-ticks-form>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="rows[{{ $key }}]" value="1">
                            <label class="mx-switch" title="Show (off = hidden from all users)">
                                <input type="checkbox" name="ticks[{{ $key }}][show]" value="1" @checked($s['ticks']['show']) aria-label="Show {{ $label }}" data-show-tick><span></span>
                            </label>
                            @foreach ($audiences as $tick => $audience)
                                <label class="mx-tick">
                                    <input type="checkbox" name="ticks[{{ $key }}][{{ $tick }}]" value="1" @checked($s['ticks'][$tick]) aria-label="{{ $label }}: {{ $audience }}"> {{ $audience }}
                                </label>
                            @endforeach
                            <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm" data-ticks-save>Save</button>
                            <span class="mx-srow-status" role="status" aria-live="polite"></span>
                        </form>
                    </div>
                    <div class="mx-srow-body" id="srow-body-{{ $key }}" hidden>
                        @include('medixa.participants._section_body', ['key' => $key, 's' => $s])
                        <div class="mx-srow-body-foot">
                            <a href="{{ route('medixa.participants.sections.edit', [$participant, $key]) }}" class="mx-btn mx-btn-primary mx-btn-sm">{{ $s['has_data'] ? 'Edit' : 'Add' }} {{ strtolower($label) }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <aside class="mx-full-side">
        @include('medixa.participants._access')

        <div class="mx-card" id="documents">
            <div class="mx-sec-head"><h2>Documents</h2></div>
            @if ($documents === [])
                <p class="mx-muted" style="margin:0">No documents uploaded.</p>
            @else
                <ul class="mx-side-list">
                    @foreach ($documents as $doc)
                        <li><a href="{{ $doc['url'] }}">{{ $doc['name'] }}</a><br>
                            <small>{{ $doc['section'] }} · {{ number_format($doc['size'] / 1024, 0) }} KB</small></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="mx-card" id="care-notes">
            <div class="mx-sec-head">
                <h2>Care notes <span class="mx-sec-count">({{ $notesCount }})</span></h2>
                <a href="{{ route('medixa.participants.notes.index', $participant) }}#add" class="mx-btn mx-btn-primary mx-btn-sm">Add note</a>
            </div>
            @if ($notes->isEmpty())
                <p class="mx-muted" style="margin:0">No care notes yet.</p>
            @else
                <ul class="mx-side-list">
                    @foreach ($notes as $note)
                        <li>
                            <small>{{ $noteCategories[$note->category] ?? ucfirst((string) $note->category) }} · {{ $note->author?->name ?? 'Former user' }} · {{ $note->created_at?->diffForHumans() }}</small>
                            <div class="mx-note-body">{{ \Illuminate\Support\Str::limit((string) $note->body, 180) }}</div>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('medixa.participants.notes.index', $participant) }}" style="font-size:14px;">All care notes</a>
            @endif
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.documentElement.classList.add('js');

        // Expand / collapse section rows.
        var toggles = Array.prototype.slice.call(document.querySelectorAll('.mx-srow-toggle'));
        function setOpen(btn, open) {
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            var body = document.getElementById(btn.getAttribute('aria-controls'));
            if (body) { body.hidden = !open; }
        }
        toggles.forEach(function (btn) {
            btn.addEventListener('click', function () { setOpen(btn, btn.getAttribute('aria-expanded') !== 'true'); });
        });
        var expand = document.querySelector('[data-expand-all]');
        var collapse = document.querySelector('[data-collapse-all]');
        if (expand) { expand.addEventListener('click', function () { toggles.forEach(function (b) { setOpen(b, true); }); }); }
        if (collapse) { collapse.addEventListener('click', function () { toggles.forEach(function (b) { setOpen(b, false); }); }); }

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
            var status = form.querySelector('.mx-srow-status');
            var row = form.closest('[data-srow]');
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
    })();
</script>
@endpush
