@extends('medixa.layouts.app')

@section('title', 'Devices')
@section('subheading', 'QR ID cards and NFC wristbands for your patients.')

@push('styles')
<style>
    .mx-dev { padding: 0; overflow: hidden; }
    .mx-dev-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; padding: 18px 24px; border-bottom: 1px solid var(--mx-line); }
    .mx-dev-name { font-size: 17px; font-weight: 700; text-decoration: none; color: var(--mx-navy); }
    .mx-dev-name:hover { color: var(--mx-blue); }
    .mx-dev-meta { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; font-size: 13px; }
    .mx-dev-body { padding: 18px 24px; display: grid; gap: 16px; }
    .mx-dev-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--mx-muted); margin-bottom: 8px; }
    .mx-dev-links { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    .mx-dev-url { display: flex; gap: 8px; }
    .mx-dev-url input { flex: 1; min-width: 0; font-size: 13px !important; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; background: #F8FBFD; }
    .mx-dev-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .mx-dev-actions form { display: flex; gap: 8px; align-items: center; margin: 0; }
    .mx-dev-sep { width: 1px; align-self: stretch; background: var(--mx-line); margin: 0 4px; }
    @media (max-width: 860px) { .mx-dev-links { grid-template-columns: 1fr; } .mx-dev-head, .mx-dev-body { padding-left: 16px; padding-right: 16px; } .mx-dev-sep { display: none; } }
</style>
@endpush

@section('content')
@if ($participants->isEmpty())
    <div class="mx-card">
        <p class="mx-muted" style="margin:0">You don't have any patients yet. Devices appear here for the patients you own.</p>
    </div>
@else
    @foreach ($participants as $p)
        <section class="mx-card mx-dev">
            <div class="mx-dev-head">
                <div>
                    @if (Route::has('medixa.participants.show'))
                        <a class="mx-dev-name" href="{{ route('medixa.participants.show', $p) }}">{{ $p->full_name }}</a>
                    @else
                        <span class="mx-dev-name">{{ $p->full_name }}</span>
                    @endif
                    <div class="mx-dev-meta" style="margin-top:6px">
                        <span class="mx-badge mx-badge-muted">{{ $idTypes[$p->id_type] ?? ($p->id_type ?: '-') }}</span>
                        @if ($p->id_active)
                            <span class="mx-badge mx-badge-ok">Active</span>
                        @else
                            <span class="mx-badge mx-badge-warn">Deactivated</span>
                        @endif
                        <span class="mx-muted">Last scanned {{ $p->last_accessed_at ? $p->last_accessed_at->diffForHumans() : 'never' }}</span>
                    </div>
                </div>
                <div class="mx-dev-actions">
                    <a class="mx-btn mx-btn-soft mx-btn-sm" href="{{ route('medixa.devices.card', $p) }}" target="_blank">ID card</a>
                    <a class="mx-btn mx-btn-soft mx-btn-sm" href="{{ route('medixa.devices.qr', ['participant' => $p, 'download' => 1]) }}">Download QR</a>
                    <button type="button" class="mx-btn mx-btn-soft mx-btn-sm" data-nfc-supported hidden
                            data-nfc-write="{{ $p->nfcLink() }}" data-nfc-name="{{ $p->full_name }}">Write to NFC tag</button>
                    @if (Route::has('medixa.orders.create') && config('medixa.features.orders', false))
                        <a class="mx-btn mx-btn-primary mx-btn-sm" href="{{ route('medixa.orders.create', ['participant' => $p->id]) }}">Order card / wristband</a>
                    @endif
                </div>
            </div>
            <div class="mx-dev-body">
                <div class="mx-dev-links">
                    @foreach ([['QR code link', $p->qrLink()], ['Wristband (NFC) link', $p->nfcLink()]] as [$linkLabel, $link])
                        <div>
                            <div class="mx-dev-label">{{ $linkLabel }}</div>
                            <div class="mx-dev-url">
                                <input type="text" readonly value="{{ $link }}" onclick="this.select()" aria-label="{{ $linkLabel }} for {{ $p->full_name }}">
                                <button type="button" class="mx-btn mx-btn-soft" data-copy="{{ $link }}">Copy</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div>
                    <div class="mx-dev-label">Manage ID</div>
                    <div class="mx-dev-actions">
                        <form method="post" action="{{ route('medixa.devices.update', $p) }}">
                            @csrf @method('PATCH')
                            <select name="id_type" aria-label="ID type for {{ $p->full_name }}">
                                @foreach ($idTypes as $value => $label)
                                    <option value="{{ $value }}" @selected($p->id_type === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="mx-btn mx-btn-soft">Save ID type</button>
                        </form>
                        <span class="mx-dev-sep" aria-hidden="true"></span>
                        <form method="post" action="{{ route('medixa.devices.update', $p) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="id_active" value="{{ $p->id_active ? 0 : 1 }}">
                            <button type="submit" class="mx-btn mx-btn-soft">{{ $p->id_active ? 'Deactivate' : 'Reactivate' }}</button>
                        </form>
                        <form method="post" action="{{ route('medixa.devices.replace', $p) }}"
                              onsubmit="return confirm('Replace the ID for {{ addslashes($p->full_name) }}? The current card and NFC tag will stop working immediately.')">
                            @csrf
                            <button type="submit" class="mx-btn mx-btn-danger">Replace ID</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    @endforeach
@endif

<div class="mx-card" style="margin-top:16px">
    <h2 style="margin-top:0;font-size:18px">NFC wristbands</h2>
    <div data-nfc-supported hidden>
        <p>This browser can write NFC tags. Press <strong>Write to NFC tag</strong> next to a patient, then hold an NTAG213/215 tag against the back of your phone. Taps are then logged as NFC.</p>
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="mx-nfc-lock"> Lock tag (permanent) - the tag can never be rewritten, even after "Replace ID"</label>
        <div id="mx-nfc-status" class="mx-card" role="status" aria-live="polite" hidden style="margin-top:12px;border-left:4px solid #0B52CC"></div>
    </div>
    <div data-nfc-unsupported>
        <p class="mx-muted">Write the patient's scan URL followed by <code>?t=nfc</code> to an NTAG213/215 tag (URL record) with any NFC writer app. Taps are then logged as NFC.</p>
        <p class="mx-muted" style="font-size:14px">Tip: open this page in Chrome on an Android phone (over HTTPS) to write tags straight from the browser.</p>
    </div>
    @if (Route::has('medixa.orders.create') && config('medixa.features.orders', false))
        <p style="margin-bottom:0"><a href="{{ route('medixa.orders.create') }}">Order printed ID cards or NFC wristbands</a></p>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var done = function () { var t = btn.textContent; btn.textContent = 'Copied'; setTimeout(function () { btn.textContent = t; }, 1500); };
        if (navigator.clipboard) { navigator.clipboard.writeText(btn.dataset.copy).then(done); }
        else { var i = btn.previousElementSibling; i.select(); document.execCommand('copy'); done(); }
    });
});
</script>
@include('medixa.devices._nfc-writer')
@endpush
