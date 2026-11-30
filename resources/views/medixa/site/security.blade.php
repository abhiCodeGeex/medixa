@extends('medixa.layouts.public')

@section('title', 'Security at Medixa')

@push('styles')
    @include('medixa.site.partials.styles')
@endpush

@section('content')
@include('medixa.site.partials.page-hero', [
    'eyebrow' => 'Security',
    'title' => 'Security at Medixa',
    'intro' => 'Participant information is health information. Here is how Medixa protects it.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mx-grid-2">
            <div class="mx-step"><h3>Encrypted in transit and at rest</h3><p>All traffic uses HTTPS (TLS). Sensitive participant fields are encrypted in the database.</p></div>
            <div class="mx-step"><h3>Role-based access</h3><p>Each person is given an access level for each participant and sees only the sections that level allows.</p></div>
            <div class="mx-step"><h3>Audit log of every access</h3><p>Every scan, view and edit is logged with who, what and when, and can be reviewed by the provider.</p></div>
            <div class="mx-step"><h3>Lost cards and bracelets</h3><p>An ID can be deactivated straight away and replaced. A deactivated QR code or NFC tag no longer opens the profile.</p></div>
            <div class="mx-step"><h3>Emergency view is limited</h3><p>Scanning without logging in shows only the emergency information the participant has chosen to share.</p></div>
            <div class="mx-step"><h3>Australian hosting (planned)</h3><p>We plan to host Medixa and store participant data in Australian data centres.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap">
        <h2>Access levels</h2>
        <div class="mx-card mx-table-wrap" style="margin-top:16px">
            <table class="mx-table">
                <thead><tr><th>Level</th><th>Role</th><th>Typically sees</th></tr></thead>
                <tbody>
                    <tr><td>—</td><td>Anyone who scans (not logged in)</td><td>Emergency information only: allergies, medications, emergency contact</td></tr>
                    <tr><td>1</td><td>Family / carer</td><td>Emergency information, daily routines and support needs</td></tr>
                    <tr><td>2</td><td>Support worker</td><td>Level 1, plus care plans and care notes</td></tr>
                    <tr><td>3</td><td>Healthcare professional</td><td>Level 2, plus medical history and clinical details</td></tr>
                    <tr><td>4</td><td>Provider / coordinator</td><td>Everything, plus managing access, IDs and the audit log</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mx-small">The participant or their provider can adjust which sections each level can see.</p>
        <p class="mx-copy" style="margin-top:18px">Found a security issue? Please <a href="{{ route('medixa.site.contact') }}">contact us</a>.</p>
    </div>
</section>
@endsection
