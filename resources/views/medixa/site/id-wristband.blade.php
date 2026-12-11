@extends('medixa.layouts.public')

@section('title', 'Medixa ID card and wristband')

@push('styles')
    @include('medixa.site.partials.styles')
@endpush

@section('content')
@include('medixa.site.partials.page-hero', [
    'eyebrow' => 'ID & wristband',
    'title' => 'Medixa ID card and wristband',
    'intro' => 'One ID. Two ways to connect. QR + NFC built into a simple patient wristband.',
])

<section class="mx-sec">
    <div class="mx-wrap mx-split">
        <div>
            <h2>Scan it. Tap it. Access it.</h2>
            <p class="mx-copy">The wristband carries a QR code and an NFC chip that both open the patient's secure Medixa profile. Neither stores health information itself — they hold a link that only works while the ID is active.</p>
            <ul class="mx-list" style="margin-top:14px">
                <li><strong>QR ID card</strong> — print it from Medixa for a wallet, lanyard or bag.</li>
                <li><strong>NFC wristband</strong> — tap with a compatible phone; the QR code works as a backup.</li>
                <li><strong>Lost or damaged?</strong> Deactivate the old ID in Medixa and link a replacement.</li>
            </ul>
        </div>
        @include('medixa.site.partials.wristband')
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-split">
        <div class="mx-id-card">
            <div>
                <div class="mx-id-label">MEDIXA ID</div>
                <strong>Alex Smith</strong>
                <span class="mx-muted">Patient</span>
            </div>
            @include('medixa.site.partials.qr')
        </div>
        <div>
            <h2>What a scan shows</h2>
            <p class="mx-copy">Without logging in: only the sections ticked Public for the patient, such as allergies, medications and an emergency contact. After logging in: the sections ticked for that person's role (Family, Carer or Doctor).</p>
        </div>
    </div>
</section>

@include('medixa.site.partials.cta')
@endsection
