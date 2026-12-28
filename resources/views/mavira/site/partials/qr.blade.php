{{-- Sample QR pointing at mavirahealth.com.au (decorative). Renders nothing if the QR library fails. --}}
@php
    try {
        $mxQr = (new \chillerlan\QRCode\QRCode)->render($qrUrl ?? 'https://mavirahealth.com.au');
    } catch (\Throwable $e) {
        $mxQr = null;
    }
@endphp
@if ($mxQr)
    <img class="mx-qr" src="{{ $mxQr }}" alt="Sample Mavira Health QR code" width="104" height="104">
@endif
