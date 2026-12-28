<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>ID card · {{ $patient->full_name }} · {{ config('mavira.brand.name') }}</title>
    <link rel="icon" href="{{ config('mavira.brand.icon') }}" type="image/svg+xml">
    @include('mavira.layouts.partials.styles')
    <style>
        body.mx-card-page { background: #eef3f8; display: block; margin: 0; padding: 32px 16px; font-family: "Segoe UI", system-ui, -apple-system, Helvetica, Arial, sans-serif; }
        .mx-card-sheet { max-width: 760px; margin: 0 auto; }
        .mx-card-toolbar { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
        .mx-id-cards { display: flex; gap: 24px; flex-wrap: wrap; justify-content: center; }
        /* CR80 card proportions (85.6 x 54 mm), shown portrait */
        .mx-id { width: 54mm; height: 85.6mm; border-radius: 4mm; box-sizing: border-box; padding: 5mm 4mm; display: flex; flex-direction: column; align-items: center; text-align: center; box-shadow: 0 6px 24px rgba(16, 44, 63, .18); -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .mx-id-front { background: #fff; color: #183E55; border: 1px solid #dbe4ec; }
        .mx-id-back { background: #102c3f; color: #fff; justify-content: center; gap: 5mm; }
        .mx-id-brand { font-weight: 800; letter-spacing: .04em; font-size: 11pt; white-space: nowrap; color: {{ config('mavira.brand.primary') }}; }
        .mx-id-brand span { color: {{ config('mavira.brand.accent') }}; }
        .mx-id-photo { width: 14mm; height: 14mm; border-radius: 50%; overflow: hidden; margin-top: 2mm; flex: none; border: 1px solid #dbe4ec; }
        .mx-id-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .mx-id-name { font-weight: 700; font-size: 12pt; margin-top: 3mm; line-height: 1.2; }
        .mx-id-role { font-size: 8pt; color: #5b6b78; text-transform: uppercase; letter-spacing: .1em; }
        .mx-id-qr { margin: auto 0 2mm; background: #fff; }
        .mx-id-qr svg { width: 34mm; height: 34mm; display: block; }
        .mx-id-site { font-size: 7pt; color: #5b6b78; }
        .mx-id-back .mx-id-brand { color: #fff; }
        .mx-id-back p { font-size: 11pt; font-weight: 600; margin: 0; line-height: 1.35; }
        .mx-id-back small { font-size: 7pt; color: #9fb4c3; }
        .mx-nfc { margin-top: 28px; }
        .mx-nfc code { word-break: break-all; display: block; background: #f4f7fa; padding: 10px; border-radius: 8px; margin-top: 6px; }
        @media print {
            body.mx-card-page { background: #fff; padding: 0; }
            .mx-no-print { display: none !important; }
            .mx-id { box-shadow: none; }
        }
    </style>
</head>
<body class="mx-card-page">
<div class="mx-card-sheet">
    <div class="mx-card-toolbar mx-no-print">
        <button type="button" class="mx-btn mx-btn-primary" onclick="window.print()">Print ID card</button>
        <a class="mx-btn mx-btn-soft" href="{{ route('mavira.devices.qr', ['patient' => $patient, 'download' => 1]) }}">Download QR (SVG)</a>
        <a class="mx-btn mx-btn-soft" href="{{ route('mavira.devices.index') }}">Back to devices</a>
    </div>

    @unless ($patient->id_active)
        <div class="mx-card mx-no-print" style="border-left:4px solid #b42318;margin-bottom:16px">This ID is deactivated - scanning this card shows "This ID is not active" until you reactivate it.</div>
    @endunless

    <div class="mx-id-cards">
        <div class="mx-id mx-id-front">
            <div class="mx-id-brand">MAVIRA HEALTH <span>ID</span></div>
            @if ($patient->photoUrl())
                <div class="mx-id-photo"><img src="{{ $patient->photoUrl() }}" alt="Photo of {{ $patient->full_name }}"></div>
            @endif
            <div class="mx-id-name">{{ $patient->full_name }}</div>
            <div class="mx-id-role">Patient</div>
            <div class="mx-id-qr">{!! $qrSvg !!}</div>
            <div class="mx-id-site">{{ preg_replace('#^https?://#', '', config('mavira.website')) }}</div>
        </div>
        <div class="mx-id mx-id-back">
            <div class="mx-id-brand">MAVIRA HEALTH</div>
            <p>Scan to securely access patient information</p>
            <small>In an emergency call 000 · {{ preg_replace('#^https?://#', '', config('mavira.website')) }}</small>
        </div>
    </div>

    <div class="mx-card mx-nfc mx-no-print">
        <h2 style="margin-top:0;font-size:18px">NFC wristband</h2>
        <p>Write this link to an NTAG213/215 tag: <code>{{ $nfcLink }}</code></p>
        <div data-nfc-supported hidden>
            <button type="button" class="mx-btn mx-btn-primary" data-nfc-write="{{ $nfcLink }}" data-nfc-name="{{ $patient->full_name }}">Write to NFC tag</button>
            <label style="display:flex;gap:8px;align-items:center;margin-top:10px"><input type="checkbox" id="mx-nfc-lock"> Lock tag (permanent)</label>
            <div id="mx-nfc-status" role="status" aria-live="polite" hidden style="margin-top:12px;padding:10px;border-left:4px solid #0B52CC;background:#f4f7fa;border-radius:6px"></div>
        </div>
        <p class="mx-muted" data-nfc-unsupported>Use any NFC writer app and add a single URL / URI record (or open this page in Chrome on Android to write it from the browser). The QR code on the card opens: {{ $qrLink }}</p>
        @if (Route::has('mavira.orders.create') && config('mavira.features.orders', false))
            <p style="margin-bottom:0"><a class="mx-btn mx-btn-soft" href="{{ route('mavira.orders.create', ['patient' => $patient->id]) }}">Order card / wristband</a></p>
        @endif
    </div>
</div>
@include('mavira.devices._nfc-writer')
</body>
</html>
