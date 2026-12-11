@extends('medixa.layouts.public')

@section('title', 'Terms of use')

@push('styles')
    @include('medixa.site.partials.styles')
@endpush

@section('content')
@include('medixa.site.partials.page-hero', ['title' => 'Terms of use'])

<section class="mx-sec">
    <div class="mx-wrap mx-prose">
        <div class="mx-draft">Draft — to be reviewed by Medixa's legal adviser. This text is a placeholder and is not yet our final terms.</div>

        <p>These terms apply to your use of Medixa (medixa.com.au). By creating an account or using Medixa, you agree to them.</p>

        <h2>Using Medixa</h2>
        <ul>
            <li>You must give accurate information and keep your login details secure.</li>
            <li>Only access patient information you are authorised to see, and only to provide care or support.</li>
            <li>Do not share, copy or use patient information for any other purpose.</li>
        </ul>

        <h2>Patient information</h2>
        <p>Owners (providers and coordinators) and the users they allow to edit are responsible for the accuracy of the information they enter. Owners are responsible for who they give access to. Keep emergency information up to date.</p>

        <h2>Not a medical service</h2>
        <p>Medixa is an information-sharing tool. It does not provide medical advice and does not replace emergency services. In an emergency, call 000.</p>

        <h2>Lost IDs</h2>
        <p>If a Medixa ID card or wristband is lost or stolen, deactivate it in Medixa as soon as possible.</p>

        <h2>Availability</h2>
        <p>We aim to keep Medixa available but cannot guarantee it will always be uninterrupted or error-free.</p>

        <h2>Consumer law</h2>
        <p>Nothing in these terms excludes rights you have under the Australian Consumer Law.</p>

        <h2>Privacy</h2>
        <p>Our <a href="{{ route('medixa.site.privacy') }}">privacy policy</a> explains how we handle personal and health information.</p>

        <h2>Changes and contact</h2>
        <p>We may update these terms. Questions? <a href="{{ route('medixa.site.contact') }}">Contact us</a>.</p>
    </div>
</section>
@endsection
