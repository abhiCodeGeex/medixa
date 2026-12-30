@extends('mavira.layouts.public')

@section('title', 'Mavira Health for NDIS providers')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'For NDIS providers',
    'title' => 'Mavira Health for NDIS providers',
    'intro' => 'Give your support workers the right participant information at the right time, and keep a clear record of who accessed what.',
])

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mx-grid-3">
            <div class="mx-step"><h3>One profile per participant</h3><p>Emergency details, medications, support needs, routines and care notes in one secure place, instead of paper folders and group chats.</p></div>
            <div class="mx-step"><h3>Access by role</h3><p>Tick which sections the public, family, carers and doctors can see, section by section. Change it at any time.</p></div>
            <div class="mx-step"><h3>Every access logged</h3><p>Each scan, view and edit is recorded, so you can see who accessed a profile and when.</p></div>
            <div class="mx-step"><h3>Care notes on shift</h3><p>Support workers can add care notes from their phone, so the next person on shift is up to date.</p></div>
            <div class="mx-step"><h3>Fast onboarding</h3><p>Add users by email with a role (Family, Carer or Doctor) and choose their participants. When someone leaves, remove their access in one step.</p></div>
            <div class="mx-step"><h3>Emergency ready</h3><p>Emergency information can be seen by scanning the participant's ID, even by someone without an account.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-center">
        <h2>Talk to us about your service</h2>
        <p class="mx-copy">We're working with providers to shape Mavira Health. Tell us about your participants and the people who support them.</p>
        <div class="mx-actions" style="justify-content:center">
            <a class="mx-btn mx-btn-primary mx-btn-lg" href="{{ route('mavira.site.contact') }}">Contact us</a>
            <a class="mx-btn mx-btn-outline mx-btn-lg" href="{{ route('mavira.register') }}">Create an account</a>
        </div>
    </div>
</section>
@endsection
