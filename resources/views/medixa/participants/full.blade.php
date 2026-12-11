@extends('medixa.layouts.app')

@section('title', $participant->full_name)
@section('subheading', 'Full profile view')

@section('header_actions')
    <a href="{{ route('medixa.participants.show', $participant) }}" class="mx-btn mx-btn-soft">Back to patient page</a>
@endsection

@include('medixa.participants._styles')

@php
    $svg = fn (string $paths, int $size = 16, int $stroke = 2) => '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="'.$stroke.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$paths.'</svg>';
    $icons = [
        'edit' => $svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>'),
        'sliders' => $svg('<path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/>'),
        'link' => $svg('<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>'),
        'print' => $svg('<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/>'),
        'notes' => $svg('<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8"/>'),
        'camera' => $svg('<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>', 14),
        'red' => $svg('<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>'),
        'orange' => $svg('<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>'),
        'chev' => $svg('<path d="m9 18 6-6-6-6"/>', 12, 3),
    ];
    $statusLabel = config('medixa.statuses.'.$participant->status, $participant->status);
    $statusChip = $participant->status === 'active' ? 'mx-chip-green' : 'mx-chip-amber';
@endphp

@push('styles')
<style>
    /* ---------- page grid ---------- */
    .mx-full { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 20px; align-items: start; }
    .mx-full-main, .mx-full-side { min-width: 0; display: grid; gap: 20px; }
    .mx-full-main > .mx-card, .mx-full-side > .mx-card { margin: 0; }
    @media (max-width: 1279px) {
        .mx-full { grid-template-columns: minmax(0, 1fr); }
        .mx-full-side { grid-template-columns: repeat(auto-fit, minmax(min(100%, 340px), 1fr)); align-items: start; }
        .mx-full-side > #access { grid-column: 1 / -1; }
    }

    /* ---------- hero ---------- */
    .mx-hero { padding: 0; overflow: hidden; }
    .mx-hero-top { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 24px; align-items: center; padding: 24px; }
    .mx-hero-photo { position: relative; width: 120px; }
    .mx-hero-photo .mx-avatar { box-shadow: 0 0 0 4px #fff, 0 0 0 5px var(--mx-line); }
    .mx-hero-photo form { margin: 0; }
    .mx-hero-photo input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .mx-photo-btn { position: absolute; left: 50%; bottom: -6px; transform: translateX(-50%); white-space: nowrap; display: inline-flex; align-items: center; gap: 6px;
        background: #fff; color: var(--mx-blue); border: 1px solid var(--mx-line); border-radius: 999px; padding: 5px 11px; font-size: 12px; font-weight: 700; cursor: pointer; box-shadow: 0 2px 6px rgba(16, 42, 67, .12); }
    .mx-photo-btn:hover { background: #F2F7FD; }
    .mx-hero-photo input[type=file]:focus-visible + .mx-photo-btn { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }
    .mx-hero-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 12px; }
    .mx-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; background: #EEF4FB; color: #1d4e89; }
    .mx-chip-green { background: #E7F6EE; color: #146c43; }
    .mx-chip-amber { background: #FFF4E0; color: #93590b; }
    .mx-chip-grey { background: #EEF1F4; color: #55636f; }
    .mx-hero-meta { margin: 0; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px 24px; }
    .mx-hero-meta div { min-width: 0; }
    .mx-hero-meta dt { font-size: 12px; font-weight: 600; color: var(--mx-muted); text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
    .mx-hero-meta dd { margin: 0; font-size: 15px; font-weight: 600; overflow-wrap: anywhere; }
    .mx-hero-qr { width: 150px; text-align: center; }
    .mx-hero-qr img { width: 124px; height: 124px; display: block; margin: 0 auto 8px; border: 1px solid var(--mx-line); border-radius: 12px; background: #fff; padding: 6px; }
    .mx-hero-qr-link { display: block; font-size: 12px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

    .mx-hero-alerts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 14px; padding: 0 24px 24px; }
    .mx-abox { border-radius: 12px; padding: 14px 16px; border: 1px solid; border-left-width: 5px; min-width: 0; }
    .mx-abox h3 { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 13px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .mx-abox h3 svg { flex: none; }
    .mx-abox ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 8px; }
    .mx-abox li { font-size: 14px; line-height: 1.4; overflow-wrap: anywhere; }
    .mx-abox li small { display: block; font-size: 13px; font-weight: 400; opacity: .9; }
    .mx-abox-red { background: #FEF3F2; border-color: #F7C7C3; border-left-color: #D92D20; color: #7a271a; }
    .mx-abox-red h3 { color: #b42318; }
    .mx-abox-orange { background: #FFF6ED; border-color: #F9D3A8; border-left-color: #E8730C; color: #6b3a0b; }
    .mx-abox-orange h3 { color: #b45309; }
    .mx-abox-empty { margin: 0; font-size: 14px; opacity: .75; }

    .mx-actionbar { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; padding: 14px 24px; border-top: 1px solid var(--mx-line); background: #F8FBFD; }
    .mx-actionbar .mx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 7px 12px; font-size: 13px; flex: 1 1 auto; }
    .mx-actionbar .mx-btn svg { flex: none; }
    .mx-actionbar-status { font-size: 13px; color: var(--mx-muted); }

    /* ---------- sections ---------- */
    .mx-secs { container-type: inline-size; }
    .mx-secs-head { display: flex; flex-wrap: wrap; gap: 10px 16px; align-items: flex-start; justify-content: space-between; margin-bottom: 14px; }
    .mx-secs-head h2 { margin: 0 0 2px; }
    .mx-secs-head p { margin: 0; font-size: 13px; }
    .mx-secs-head-btns { display: flex; gap: 8px; }
    .mx-sgrid { display: grid; grid-template-columns: minmax(0, 1fr) 64px repeat(4, 62px); align-items: center; column-gap: 4px; }
    .mx-scols { padding: 0 14px 8px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--mx-muted); }
    .mx-scols span { text-align: center; }
    .mx-scols span:first-child { text-align: left; }
    .mx-srow { border: 1px solid var(--mx-line); border-radius: 12px; margin-bottom: 8px; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .mx-srow:hover { border-color: #C9D8E3; }
    .mx-srow.is-hidden { background: #F7F9FB; }
    .mx-srow.is-hidden .mx-srow-toggle strong { color: var(--mx-muted); }
    .mx-srow-head { padding: 10px 14px; }
    .mx-srow-head form { display: contents; }
    .mx-srow-toggle { min-width: 0; display: flex; gap: 10px; align-items: flex-start; text-align: left; background: none; border: 0; padding: 4px 0; font: inherit; color: inherit; cursor: pointer; }
    .mx-srow-toggle:focus-visible { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; border-radius: 6px; }
    .mx-srow-toggle strong { font-size: 15px; }
    .mx-srow-toggle small { display: block; color: var(--mx-muted); font-size: 13px; font-weight: 400; margin-top: 1px; }
    .mx-srow-chev { flex: none; width: 22px; height: 22px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; background: #EEF4FB; color: var(--mx-blue); transition: transform .15s; margin-top: 1px; }
    .mx-srow-toggle[aria-expanded="true"] .mx-srow-chev { transform: rotate(90deg); }
    .mx-srow-red .mx-srow-toggle strong { color: #b42318; }
    .mx-srow-orange .mx-srow-toggle strong { color: #b45309; }
    .mx-srow-status { display: inline-block; margin-left: 6px; font-size: 12px; font-weight: 600; color: #146c43; }
    .mx-srow-status.is-error { color: var(--mx-danger); }
    .mx-cell { display: flex; justify-content: center; align-items: center; }
    .mx-tick { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; margin: 0; cursor: pointer; }
    .mx-tick input { width: 18px; height: 18px; accent-color: var(--mx-blue); cursor: pointer; margin: 0; }
    .mx-tick-text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .js [data-ticks-save] { display: none; }
    .mx-srow-body { border-top: 1px solid var(--mx-line); padding: 16px; }
    .mx-srow-body-foot { margin-top: 12px; display: flex; justify-content: flex-end; }
    .mx-switch { position: relative; display: inline-block; width: 40px; height: 22px; margin: 0; flex: none; }
    .mx-switch input { position: absolute; inset: 0; width: 100% !important; height: 100% !important; margin: 0; opacity: 0; cursor: pointer; z-index: 1; }
    .mx-switch span { position: absolute; inset: 0; border-radius: 999px; background: #C9D8E3; transition: background .15s; }
    .mx-switch span::after { content: ''; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
    .mx-switch input:checked + span { background: var(--mx-blue); }
    .mx-switch input:checked + span::after { transform: translateX(18px); }
    .mx-switch input:focus-visible + span { outline: 3px solid rgba(11, 82, 204, .45); outline-offset: 2px; }

    @container (max-width: 600px) {
        .mx-scols { display: none; }
        .mx-sgrid.mx-srow-head { grid-template-columns: repeat(5, minmax(0, 1fr)); row-gap: 10px; }
        .mx-srow-toggle { grid-column: 1 / -1; padding-bottom: 10px; border-bottom: 1px dashed var(--mx-line); }
        .mx-cell { flex-direction: column; gap: 4px; }
        .mx-cell .mx-tick { flex-direction: column; gap: 4px; }
        .mx-tick-text { position: static; width: auto; height: auto; clip: auto; overflow: visible; font-size: 11px !important; font-weight: 600; color: var(--mx-muted); }
    }

    /* ---------- side ---------- */
    .mx-side-list { list-style: none; margin: 0; padding: 0; }
    .mx-side-list li { padding: 12px 0; border-bottom: 1px solid #EEF3F7; min-width: 0; overflow-wrap: anywhere; }
    .mx-side-list li:first-child { padding-top: 0; }
    .mx-side-list li:last-child { border-bottom: 0; }
    .mx-side-list small { color: var(--mx-muted); }
    .mx-note-body { white-space: pre-line; font-size: 14px; margin-top: 4px; }
    .mx-side-foot { display: inline-block; margin-top: 10px; font-size: 14px; font-weight: 600; }

    /* ---------- hero responsive ---------- */
    @media (max-width: 760px) {
        .mx-hero-top { grid-template-columns: auto minmax(0, 1fr); grid-template-areas: "photo qr" "info info"; gap: 18px; padding: 18px; }
        .mx-hero-photo { grid-area: photo; }
        .mx-hero-info { grid-area: info; }
        .mx-hero-qr { grid-area: qr; justify-self: end; width: 128px; }
        .mx-hero-qr img { width: 104px; height: 104px; }
        .mx-hero-alerts { padding: 0 18px 18px; }
        .mx-actionbar { padding: 12px 18px; }
        .mx-actionbar .mx-btn { flex: 1 1 calc(50% - 8px); justify-content: center; }
    }

    @media (max-width: 420px) {
        .mx-hero-photo { width: 96px; }
        .mx-hero-photo .mx-avatar { width: 96px !important; height: 96px !important; font-size: 34px !important; }
        .mx-hero-qr { width: 104px; }
        .mx-hero-qr img { width: 88px; height: 88px; }
    }
</style>
@endpush

@section('content')
<div class="mx-full">
    <div class="mx-full-main">
        {{-- Profile, alerts and all actions --}}
        <div class="mx-card mx-hero">
            <div class="mx-hero-top">
                <div class="mx-hero-photo">
                    @include('medixa.participants._avatar', ['participant' => $participant, 'size' => 120])
                    <form method="post" action="{{ route('medixa.participants.photo.update', $participant) }}" enctype="multipart/form-data" data-photo-form>
                        @csrf
                        <input type="file" id="pf-photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
                        <label for="pf-photo" class="mx-photo-btn">{!! $icons['camera'] !!}{{ $participant->photo_path ? 'Update photo' : 'Add photo' }}</label>
                        <noscript><button type="submit" class="mx-btn mx-btn-soft mx-btn-sm" style="margin-top:14px">Upload</button></noscript>
                    </form>
                </div>

                <div class="mx-hero-info">
                    <div class="mx-hero-chips">
                        <span class="mx-chip {{ $statusChip }}">{{ $statusLabel }}</span>
                        <span class="mx-chip">{{ config('medixa.id_types.'.$participant->id_type, $participant->id_type) }}</span>
                        @unless ($participant->id_active)<span class="mx-chip mx-chip-grey">ID inactive</span>@endunless
                    </div>
                    <dl class="mx-hero-meta">
                        <div>
                            <dt>Date of birth</dt>
                            <dd>{{ $participant->date_of_birth ? $participant->date_of_birth->format('j M Y').' (age '.$participant->date_of_birth->age.')' : 'Not set' }}</dd>
                        </div>
                        @if ($address !== '')
                            <div>
                                <dt>Address</dt>
                                <dd>{{ $address }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>

                <div class="mx-hero-qr">
                    @if ($hasQr)
                        <img src="{{ route('medixa.devices.qr', [$participant, 'size' => 280]) }}" alt="QR code for {{ $participant->full_name }}'s scan page" width="124" height="124">
                    @endif
                    <a href="{{ $qrLink }}" class="mx-hero-qr-link" target="_blank" rel="noopener" title="{{ $qrLink }}">{{ preg_replace('#^https?://#', '', $qrLink) }}</a>
                </div>
            </div>

            <div class="mx-hero-alerts">
                @foreach ($alerts as $key => $box)
                    <section class="mx-abox mx-abox-{{ $box['tone'] }}" aria-label="{{ $box['label'] }}">
                        <h3>{!! $icons[$box['tone']] ?? '' !!}{{ $box['label'] }}</h3>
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

            <div class="mx-actionbar" role="toolbar" aria-label="Patient actions">
                <a href="{{ route('medixa.participants.edit', $participant) }}" class="mx-btn mx-btn-primary">{!! $icons['edit'] !!}Edit profile</a>
                <a href="{{ route('medixa.participants.settings', $participant) }}" class="mx-btn mx-btn-soft">{!! $icons['sliders'] !!}Section settings</a>
                <button type="button" class="mx-btn mx-btn-soft" data-copy-link="{{ $qrLink }}">{!! $icons['link'] !!}Copy patient link</button>
                @if ($hasIdCard)
                    <a href="{{ route('medixa.devices.card', $participant) }}" class="mx-btn mx-btn-soft" target="_blank" rel="noopener">{!! $icons['print'] !!}Print ID card</a>
                @endif
                <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-btn mx-btn-soft">{!! $icons['notes'] !!}Care notes</a>
                <span class="mx-actionbar-status" role="status" aria-live="polite" data-copy-status></span>
            </div>
        </div>

        {{-- Sections --}}
        <div class="mx-card mx-secs">
            <div class="mx-secs-head">
                <div>
                    <h2>Profile sections</h2>
                    <p class="mx-muted">Show and the ticks save straight away. Open a section to see its information.</p>
                </div>
                <div class="mx-secs-head-btns">
                    <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-expand-all>Expand all</button>
                    <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-collapse-all>Collapse all</button>
                </div>
            </div>

            <div class="mx-sgrid mx-scols" aria-hidden="true">
                <span>Section</span><span>Show</span>
                @foreach ($audiences as $audience)<span>{{ $audience }}</span>@endforeach
            </div>

            @foreach ($sections as $key => $s)
                @php $tone = \App\Services\Medixa\SectionPresenter::ALERT_SECTIONS[$key] ?? null; $label = $s['def']['label'] ?? $key; @endphp
                <div @class(['mx-srow', 'is-hidden' => ! $s['visible'], 'mx-srow-'.$tone => $tone]) data-srow="{{ $key }}">
                    <div class="mx-sgrid mx-srow-head">
                        <button type="button" class="mx-srow-toggle" aria-expanded="false" aria-controls="srow-body-{{ $key }}">
                            <span class="mx-srow-chev">{!! $icons['chev'] !!}</span>
                            <span>
                                <strong>{{ $label }}</strong>@if ($s['is_list'])<span class="mx-sec-count"> ({{ count($s['items']) }})</span>@endif
                                <span class="mx-badge mx-badge-muted" data-hidden-badge @if ($s['visible']) hidden @endif>Hidden</span>
                                <span class="mx-srow-status" role="status" aria-live="polite"></span>
                                @if (! empty($s['def']['description']))<small>{{ $s['def']['description'] }}</small>@endif
                            </span>
                        </button>
                        <form method="post" action="{{ route('medixa.participants.settings.update', $participant) }}" data-ticks-form>
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="rows[{{ $key }}]" value="1">
                            <div class="mx-cell mx-cell-show">
                                <label class="mx-switch" title="Show (off = hidden from all users)">
                                    <input type="checkbox" name="ticks[{{ $key }}][show]" value="1" @checked($s['ticks']['show']) aria-label="Show {{ $label }}" data-show-tick><span></span>
                                </label>
                                <span class="mx-tick-text" aria-hidden="true">Show</span>
                            </div>
                            @foreach ($audiences as $tick => $audience)
                                <div class="mx-cell">
                                    <label class="mx-tick">
                                        <input type="checkbox" name="ticks[{{ $key }}][{{ $tick }}]" value="1" @checked($s['ticks'][$tick]) aria-label="{{ $label }}: {{ $audience }}">
                                        <span class="mx-tick-text" aria-hidden="true">{{ $audience }}</span>
                                    </label>
                                </div>
                            @endforeach
                            <button type="submit" class="mx-btn mx-btn-soft mx-btn-sm" data-ticks-save>Save</button>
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
                <a href="{{ route('medixa.participants.notes.index', $participant) }}" class="mx-side-foot">All care notes</a>
            @endif
        </div>
    </aside>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.documentElement.classList.add('js');

        // Photo: upload as soon as a file is chosen.
        var photoForm = document.querySelector('[data-photo-form]');
        if (photoForm) {
            photoForm.querySelector('input[type=file]').addEventListener('change', function () {
                if (this.files && this.files.length) { photoForm.submit(); }
            });
        }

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
            var row = form.closest('[data-srow]');
            var status = row.querySelector('.mx-srow-status');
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
