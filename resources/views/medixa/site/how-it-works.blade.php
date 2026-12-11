@extends('medixa.layouts.public')

@section('title', 'How Medixa works')

@push('styles')
    @include('medixa.site.partials.styles')
@endpush

@section('content')
@include('medixa.site.partials.page-hero', [
    'eyebrow' => 'How it works',
    'title' => 'How Medixa works',
    'intro' => 'Each participant has one secure profile. A QR ID card or NFC wristband links people who provide care to the information appropriate to their role.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mx-grid-3">
            <div class="mx-step"><div class="mx-num">01 SCAN</div><h3>Scan the QR code</h3><p>Any phone camera can scan the QR code on the participant's ID card or wristband. No app to install.</p></div>
            <div class="mx-step"><div class="mx-num">02 TAP</div><h3>Tap the wristband</h3><p>NFC-enabled wristbands open the same profile with a tap on a compatible phone.</p></div>
            <div class="mx-step"><div class="mx-num">03 SUPPORT</div><h3>See what you need</h3><p>Logged-in, authorised people see the sections ticked for their role. Every access is logged.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-split">
        <div>
            <h2>Setting up a profile</h2>
            <ol class="mx-list">
                <li><strong>Create an account</strong> as a provider, coordinator or family member.</li>
                <li><strong>Add the participant</strong> and fill in emergency information first: allergies, medications and an emergency contact.</li>
                <li><strong>Invite the care team</strong> and give each person a role: Family, Carer, Doctor or Manager.</li>
                <li><strong>Link an ID</strong>: print a QR ID card or attach an NFC wristband.</li>
            </ol>
        </div>
        <div>
            <h2>When someone scans</h2>
            <ul class="mx-list">
                <li><strong>Not logged in:</strong> only the emergency information the participant has chosen to show.</li>
                <li><strong>Logged in and authorised:</strong> the sections allowed for their role.</li>
                <li><strong>Lost or replaced ID:</strong> the old card or wristband is deactivated and stops working.</li>
            </ul>
            <p class="mx-copy" style="margin-top:14px">A Medixa mobile app and watch app are coming soon.</p>
        </div>
    </div>
</section>

@include('medixa.site.partials.cta')
@endsection
