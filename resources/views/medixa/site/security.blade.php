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
            <div class="mx-step"><h3>Lost cards and wristbands</h3><p>An ID can be deactivated straight away and replaced. A deactivated QR code or NFC tag no longer opens the profile.</p></div>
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
                <thead><tr><th>Level</th><th>What they can do (by default)</th></tr></thead>
                <tbody>
                    <tr><td>Anyone who scans (not logged in)</td><td>Sees the emergency information only: photo, emergency contact, allergies and medications</td></tr>
                    <tr><td>Level 1</td><td>Views the participant's profile</td></tr>
                    <tr><td>Level 2</td><td>Views the profile and adds care notes</td></tr>
                    <tr><td>Level 3</td><td>Views, adds and edits the profile and care notes</td></tr>
                    <tr><td>Level 4</td><td>Everything, including deleting information, managing who has access, IDs and the audit log</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mx-small">The provider can change what each level can view, add, edit and delete, section by section, and hide sections for a participant.</p>
        <p class="mx-copy" style="margin-top:18px">Found a security issue? Please <a href="{{ route('medixa.site.contact') }}">contact us</a>.</p>
    </div>
</section>
@endsection
