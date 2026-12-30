@extends('mavira.layouts.public')

@section('title', 'How Mavira Health works')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'How it works',
    'title' => 'How Mavira Health works',
    'intro' => 'Each participant has one secure profile. A QR ID card or NFC wristband links people who provide care to the information appropriate to their role.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mx-grid-3">
            <div class="mx-step"><div class="mx-num">01 SCAN</div><h3>Scan the QR code</h3><p>Any phone camera can scan the QR code on the participant's ID card or wristband. No app to install.</p></div>
            <div class="mx-step"><div class="mx-num">02 TAP</div><h3>Tap the wristband</h3><p>NFC-enabled wristbands open the same profile with a tap on a compatible phone.</p></div>
            <div class="mx-step"><div class="mx-num">03 SUPPORT</div><h3>See what you need</h3><p>Logged-in users see the sections ticked for their role (Family, Carer or Doctor). Every access is logged.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-split">
        <div>
            <h2>Setting up a profile</h2>
            <ol class="mx-list">
                <li><strong>Create an owner account</strong> as a provider or support coordinator.</li>
                <li><strong>Add the participant</strong> and fill in emergency information first: allergies, medications and an emergency contact.</li>
                <li><strong>Add users</strong>: invite each person by email with a role (Family, Carer or Doctor), tick Edit Profile if they may update the profile, and choose which participants they can open.</li>
                <li><strong>Choose what each section shows</strong>: tick Public, Family, Carer or Doctor for every section.</li>
                <li><strong>Link an ID</strong>: print a QR ID card or attach an NFC wristband.</li>
            </ol>
        </div>
        <div>
            <h2>When someone scans</h2>
            <ul class="mx-list">
                <li><strong>Not logged in:</strong> only the sections ticked Public for the participant.</li>
                <li><strong>Logged in and authorised:</strong> the sections ticked for their role (Family, Carer or Doctor).</li>
                <li><strong>Lost or replaced ID:</strong> the old card or wristband is deactivated and stops working.</li>
            </ul>
            <p class="mx-copy" style="margin-top:14px">A Mavira Health mobile app and watch app are coming soon.</p>
        </div>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
