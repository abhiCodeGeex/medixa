@extends('mavira.layouts.public')

@section('title', 'QR and NFC products')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'Mavira Health ID',
    'title' => 'QR and NFC products for everyday support',
    'intro' => 'Practical and durable options to give participants quick, secure access to their information.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        @include('mavira.site.partials.products')
        <p class="mx-small" style="margin-top:24px">Pictures are illustrations. Final products may look different.</p>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-split" style="align-items:start">
        <div>
            <h2>Scan it. Tap it. Access it.</h2>
            <p class="mx-copy">Every product opens the participant's secure Mavira Health profile. None of them stores health information itself: they hold a link that only works while the ID is active.</p>
            <ul class="mx-list" style="margin-top:14px">
                <li><strong>QR code</strong>: opens with any phone camera, no app needed.</li>
                <li><strong>NFC wristband</strong>: tap with a compatible phone.</li>
                <li><strong>Lost or damaged?</strong> Deactivate the old ID in Mavira Health and link a replacement.</li>
            </ul>
        </div>
        <div>
            <h2>What a scan shows</h2>
            <p class="mx-copy">Without logging in: only the sections ticked Public for the participant, such as allergies, medications and an emergency contact. After logging in: the sections ticked for that person's role (Family, Carer or Doctor).</p>
            <div class="mx-actions"><a class="mx-btn mx-btn-outline" href="{{ route('mavira.site.example') }}">View example profile</a></div>
        </div>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
