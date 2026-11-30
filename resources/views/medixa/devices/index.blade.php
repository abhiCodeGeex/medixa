@extends('medixa.layouts.app')

@section('title', 'Devices')
@section('subheading', 'QR ID cards and NFC wristbands for the participants you manage.')

@section('content')
<div class="mx-card">
    @if ($participants->isEmpty())
        <p class="mx-muted">You don't manage any participants yet. Devices appear here for participants where you hold level {{ config('medixa.manage_level', 4) }}.</p>
    @else
        <div style="overflow-x:auto">
        <table class="mx-table">
            <thead>
                <tr>
                    <th>Participant</th>
                    <th>ID type</th>
                    <th>ID status</th>
                    <th>Scan URL</th>
                    <th>Last accessed</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($participants as $p)
                <tr>
                    <td>
                        @if (Route::has('medixa.participants.show'))
                            <a href="{{ route('medixa.participants.show', $p) }}">{{ $p->full_name }}</a>
                        @else
                            {{ $p->full_name }}
                        @endif
                    </td>
                    <td>{{ $idTypes[$p->id_type] ?? ($p->id_type ?: '-') }}</td>
                    <td>
                        @if ($p->id_active)
                            <span class="mx-badge mx-badge-ok">Active</span>
                        @else
                            <span class="mx-badge mx-badge-muted">Deactivated</span>
                        @endif
                    </td>
                    <td style="min-width:220px">
                        <div class="mx-row" style="gap:6px;flex-wrap:nowrap">
                            <input type="text" readonly value="{{ $p->scanUrl() }}" class="mx-field" style="font-size:12px;min-width:160px" onclick="this.select()" aria-label="Scan URL for {{ $p->full_name }}">
                            <button type="button" class="mx-btn mx-btn-soft" data-copy="{{ $p->scanUrl() }}">Copy</button>
                        </div>
                    </td>
                    <td>{{ $p->last_accessed_at ? $p->last_accessed_at->diffForHumans() : 'Never' }}</td>
                    <td>
                        <div class="mx-row" style="gap:6px;flex-wrap:wrap">
                            <a class="mx-btn mx-btn-soft" href="{{ route('medixa.devices.card', $p) }}" target="_blank">ID card</a>
                            <a class="mx-btn mx-btn-soft" href="{{ route('medixa.devices.qr', ['participant' => $p, 'download' => 1]) }}">Download QR (SVG)</a>
                            <button type="button" class="mx-btn mx-btn-soft" data-nfc-supported hidden
                                    data-nfc-write="{{ $p->scanUrl() }}?t=nfc" data-nfc-name="{{ $p->full_name }}">Write to NFC tag</button>
                            @if (Route::has('medixa.orders.create'))
                                <a class="mx-btn mx-btn-soft" href="{{ route('medixa.orders.create', ['participant' => $p->id]) }}">Order card / wristband</a>
                            @endif

                            <form method="post" action="{{ route('medixa.devices.update', $p) }}" class="mx-row" style="gap:4px">
                                @csrf @method('PATCH')
                                <select name="id_type" class="mx-field" aria-label="ID type">
                                    @foreach ($idTypes as $value => $label)
                                        <option value="{{ $value }}" @selected($p->id_type === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="mx-btn mx-btn-soft">Change ID type</button>
                            </form>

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
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
    @endif
</div>

<div class="mx-card" style="margin-top:16px">
    <h2 style="margin-top:0;font-size:18px">NFC wristbands</h2>
    <div data-nfc-supported hidden>
        <p>This browser can write NFC tags. Press <strong>Write to NFC tag</strong> next to a participant, then hold an NTAG213/215 tag against the back of your phone. Taps are then logged as NFC.</p>
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="mx-nfc-lock"> Lock tag (permanent) - the tag can never be rewritten, even after "Replace ID"</label>
        <div id="mx-nfc-status" class="mx-card" role="status" aria-live="polite" hidden style="margin-top:12px;border-left:4px solid #0B52CC"></div>
    </div>
    <div data-nfc-unsupported>
        <p class="mx-muted">Write the participant's scan URL followed by <code>?t=nfc</code> to an NTAG213/215 tag (URL record) with any NFC writer app. Taps are then logged as NFC.</p>
        <p class="mx-muted" style="font-size:14px">Tip: open this page in Chrome on an Android phone (over HTTPS) to write tags straight from the browser.</p>
    </div>
    @if (Route::has('medixa.orders.create'))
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
