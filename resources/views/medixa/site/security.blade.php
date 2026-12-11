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
            <div class="mx-step"><h3>Role-based access</h3><p>Each person is given a role for each participant (Family, Carer, Doctor or Manager) and sees only the sections ticked for that role.</p></div>
            <div class="mx-step"><h3>Audit log of every access</h3><p>Every scan, view and edit is logged with who, what and when, and can be reviewed by the provider.</p></div>
            <div class="mx-step"><h3>Lost cards and wristbands</h3><p>An ID can be deactivated straight away and replaced. A deactivated QR code or NFC tag no longer opens the profile.</p></div>
            <div class="mx-step"><h3>Emergency view is limited</h3><p>Scanning without logging in shows only the information ticked Public, such as red alerts, allergies, medications and emergency contacts.</p></div>
            <div class="mx-step"><h3>Australian hosting (planned)</h3><p>We plan to host Medixa and store participant data in Australian data centres.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap">
        <h2>Roles</h2>
        <div class="mx-card mx-table-wrap" style="margin-top:16px">
            <table class="mx-table">
                <thead><tr><th>Role</th><th>What they see (by default)</th></tr></thead>
                <tbody>
                    <tr><td>Anyone who scans (not logged in)</td><td>The photo, first name and the sections ticked Public: red alerts, high-risk health conditions, medications, emergency contacts and allergies</td></tr>
                    <tr><td>Family</td><td>The participant's details, communication, medications, contacts, allergies, personal care and alerts</td></tr>
                    <tr><td>Carer</td><td>Everything Family sees, plus the diagnosis</td></tr>
                    <tr><td>Doctor</td><td>Everything Carer sees</td></tr>
                    <tr><td>Manager</td><td>Every section, including hidden ones; also manages who has access, IDs and the audit log</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mx-small">Everyone with access can read and add care notes. A person can change the profile only when "Edit Profile" is ticked for them (Managers always can).
            The Manager chooses, section by section, which roles see it, whether it is public, and can hide a section completely.</p>
        <p class="mx-copy" style="margin-top:18px">Found a security issue? Please <a href="{{ route('medixa.site.contact') }}">contact us</a>.</p>
    </div>
</section>
@endsection
