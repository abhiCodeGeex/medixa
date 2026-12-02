@extends('medixa.layouts.public')

@section('title', 'Resources and FAQ')

@push('styles')
    @include('medixa.site.partials.styles')
@endpush

@section('content')
@include('medixa.site.partials.page-hero', [
    'eyebrow' => 'Resources',
    'title' => 'Resources and FAQ',
    'intro' => 'Answers to common questions about Medixa.',
])

<section class="mx-sec">
    <div class="mx-wrap mx-split" style="align-items:start">
        <div class="mx-faq">
            <h2>Frequently asked questions</h2>
            <details open>
                <summary>Who is Medixa for?</summary>
                <p>NDIS participants and the people who support them: families and carers, support workers, healthcare professionals, and providers or support coordinators.</p>
            </details>
            <details>
                <summary>What can someone see if they scan without logging in?</summary>
                <p>Only the emergency information the participant has chosen to share, such as allergies, medications and an emergency contact.</p>
            </details>
            <details>
                <summary>Do I need an app to scan?</summary>
                <p>No. The QR code opens in any phone browser. NFC wristbands work with phones that support NFC.</p>
            </details>
            <details>
                <summary>What happens if a card or wristband is lost?</summary>
                <p>Deactivate it in Medixa and it stops working straight away. You can then link a replacement.</p>
            </details>
            <details>
                <summary>Who decides what each person can see?</summary>
                <p>The participant or their provider gives each person an access level, and can change or remove it at any time.</p>
            </details>
            <details>
                <summary>Is every access recorded?</summary>
                <p>Yes. Every scan, view and edit is logged so providers can see who accessed a profile and when.</p>
            </details>
            <details>
                <summary>Where is data stored?</summary>
                <p>Data is encrypted. We plan to store participant data in Australia. See our <a href="{{ route('medixa.site.security') }}">security page</a>.</p>
            </details>
        </div>
        <div>
            <div class="mx-card">
                <span class="mx-eyebrow">Mobile app — coming soon</span>
                <h3 style="margin:0 0 8px">Medixa on your phone and watch</h3>
                <p class="mx-muted" style="margin:0">We're working on a Medixa mobile app and watch app. Until then, Medixa works in any phone browser.</p>
            </div>
            <div class="mx-card">
                <h3 style="margin:0 0 8px">Still have a question?</h3>
                <p class="mx-muted" style="margin:0 0 14px">We're happy to help.</p>
                <a class="mx-btn mx-btn-primary" href="{{ route('medixa.site.contact') }}">Contact us</a>
            </div>
        </div>
    </div>
</section>
@endsection
