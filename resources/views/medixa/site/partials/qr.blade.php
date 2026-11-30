{{-- Sample QR pointing at medixa.com.au (decorative). Renders nothing if the QR library fails. --}}
@php
    try {
        $mxQr = (new \chillerlan\QRCode\QRCode)->render($qrUrl ?? 'https://medixa.com.au');
    } catch (\Throwable $e) {
        $mxQr = null;
    }
@endphp
@if ($mxQr)
    <img class="mx-qr" src="{{ $mxQr }}" alt="Sample Medixa QR code" width="104" height="104">
@endif
