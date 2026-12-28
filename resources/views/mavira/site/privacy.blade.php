@extends('mavira.layouts.public')

@section('title', 'Privacy policy')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', ['title' => 'Privacy policy'])

<section class="mx-sec">
    <div class="mx-wrap mx-prose">
        <div class="mx-draft">Draft — to be reviewed by Mavira Health's legal adviser. This text is a placeholder and is not yet our final policy.</div>

        <p>Mavira Health ("we", "us") provides a platform for storing and sharing patient information with authorised people who provide care. We handle personal information, including health information, in line with the <em>Privacy Act 1988</em> (Cth) and the Australian Privacy Principles (APPs).</p>

        <h2>Information we collect</h2>
        <ul>
            <li>Account details for users: name, email address, business details for owners, and role.</li>
            <li>Patient information entered by the patient's owner (their provider or coordinator) or by users they have allowed to edit, which may include health information such as allergies, medications, conditions, support needs and care notes.</li>
            <li>Access records: who scanned, viewed or edited a profile, and when.</li>
            <li>Technical information such as IP address and browser type, used for security.</li>
        </ul>

        <h2>Health information and consent</h2>
        <p>Health information is sensitive information under the Privacy Act. We collect it only with consent from the patient or a person authorised to act for them, and only to support their care.</p>

        <h2>How we use information</h2>
        <p>To provide the service, show patient information to people authorised to see it, keep an audit log of access, keep the platform secure, and respond to enquiries. We do not sell personal information.</p>

        <h2>Who can see patient information</h2>
        <p>Only the patient's owner (their provider or coordinator) and the users the owner has assigned to the patient. Each user has a role (Family, Carer or Doctor) and sees only the sections ticked for that role. Sections ticked Public can be seen by anyone who scans the patient's ID.</p>

        <h2>Storage and security</h2>
        <p>Information is encrypted in transit and at rest. We intend to store patient data in Australia. Where a service provider outside Australia is used, we will take reasonable steps to ensure it handles information consistently with the APPs.</p>

        <h2>Access and correction</h2>
        <p>You can ask to access or correct personal information we hold about you. Many details can be updated directly in Mavira Health.</p>

        <h2>Complaints</h2>
        <p>If you have a privacy concern, please <a href="{{ route('mavira.site.contact') }}">contact us</a>. If you are not satisfied with our response, you can contact the Office of the Australian Information Commissioner (OAIC).</p>

        <h2>Changes</h2>
        <p>We may update this policy. The current version will always be on this page.</p>
    </div>
</section>
@endsection
