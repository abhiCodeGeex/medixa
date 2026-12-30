@extends('mavira.layouts.public')

@section('title', 'Security at Mavira Health')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'Security',
    'title' => 'Security at Mavira Health',
    'intro' => 'Participant information is health information. Here is how Mavira Health protects it.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mx-grid-2">
            <div class="mx-step"><h3>Encrypted in transit and at rest</h3><p>All traffic uses HTTPS (TLS). Sensitive participant fields are encrypted in the database.</p></div>
            <div class="mx-step"><h3>Role-based access</h3><p>Each user has a role (Family, Carer or Doctor) and sees only the participants assigned to them and the sections ticked for their role. Only users with Edit Profile can change the profile.</p></div>
            <div class="mx-step"><h3>Audit log of every access</h3><p>Every scan, view and edit is logged with who, what and when, and can be reviewed by the owner.</p></div>
            <div class="mx-step"><h3>Lost cards and wristbands</h3><p>An ID can be deactivated straight away and replaced. A deactivated QR code or NFC tag no longer opens the profile.</p></div>
            <div class="mx-step"><h3>Emergency view is limited</h3><p>Scanning without logging in shows only the sections ticked Public for the participant.</p></div>
            <div class="mx-step"><h3>Australian hosting (planned)</h3><p>We plan to host Mavira Health and store participant data in Australian data centres.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap">
        <h2>Roles</h2>
        <div class="mx-card mx-table-wrap" style="margin-top:16px">
            <table class="mx-table">
                <thead><tr><th>Who</th><th>What they can see and do</th></tr></thead>
                <tbody>
                    <tr><td>Anyone who scans (not logged in)</td><td>Sees only the sections ticked Public</td></tr>
                    <tr><td>Family, Carer or Doctor (users)</td><td>See the participants assigned to them and the sections ticked for their role, and read and add care notes. With Edit Profile they can also add, change and remove information in those sections.</td></tr>
                    <tr><td>Owner (provider or coordinator)</td><td>Everything: sees and edits all sections, and manages users, participants, IDs and the audit log</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mx-small">For every section of a participant the owner ticks who can see it (Public, Family, Carer, Doctor), or hides the section completely.</p>
        <p class="mx-copy" style="margin-top:18px">Found a security issue? Please <a href="{{ route('mavira.site.contact') }}">contact us</a>.</p>
    </div>
</section>
@endsection
