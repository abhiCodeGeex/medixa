{{-- What a scan opens, with a made-up participant. Static: no database, no real person. --}}
@extends('mavira.layouts.public')

@section('title', 'Example participant profile')

@push('styles')
    <meta name="robots" content="noindex">
    @include('mavira.site.partials.styles')
@endpush

@section('content')
@include('mavira.site.partials.page-hero', [
    'eyebrow' => 'Live example',
    'title' => 'Example participant profile',
    'intro' => 'The kind of information someone sees when they scan a Mavira Health ID without logging in. Jordan Davis is not a real person.',
])

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap">
        <div class="mv-example">
            <div class="mx-draft">Example only: made-up information.</div>
            <div class="mv-example-top">
                <img class="mv-face" src="/images/mavira/site/example-person.webp" alt="">
                <div><h2>Jordan Davis</h2><span class="mx-muted">Participant ID: MV-10482</span></div>
            </div>
            @foreach ([
                ['alert', 'Allergies', ['Penicillin: rash and swelling', 'Peanuts'], true],
                ['cross', 'Conditions', ['Epilepsy', 'Asthma'], false],
                ['pill', 'Medications', ['Reliever inhaler, carried in backpack', 'Daily epilepsy medication, morning and night'], false],
                ['users', 'Communication', ['Uses short sentences. Give Jordan time to answer.', 'Loud, busy places can be overwhelming.'], false],
                ['phone', 'Emergency contact', ['Sam Davis (parent)'], false],
            ] as [$icon, $title, $lines, $alert])
                <section @class(['is-alert' => $alert])>
                    <h3>@include('mavira.site.partials.icon', ['name' => $icon]) {{ $title }}</h3>
                    <ul>@foreach ($lines as $line)<li>{{ $line }}</li>@endforeach</ul>
                </section>
            @endforeach
            <p class="mx-copy">The account owner chooses which sections the public can see. Everything else needs a login, and a PIN can be added to the scan page.</p>
        </div>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
