{{--
    Mavira Health home page ("/" when config('mavira.home_page') === 'mavira'). Follows the client's
    December 2026 mock-up. Pictures in /images/mavira/site are placeholders cut from that mock-up.
--}}
@extends('mavira.layouts.public')

@section('title', 'A simpler way to share and manage participant information')
@section('description', 'A secure, flexible platform for NDIS participants, carers and health professionals to store, share and access important information when it is needed.')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
<section class="mv-hero">
    <div class="mv-hero-photo" role="img" aria-label="A smiling young man wearing glasses and a backpack"></div>
    <div class="mx-wrap">
        <div class="mv-hero-text">
            <h1>A simpler way to share and manage participant information</h1>
            <p>Mavira Health is a secure, flexible platform for NDIS participants, carers and health professionals to store, share and access important information when it's needed.</p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-primary mx-btn-lg" href="{{ route('mavira.register') }}">Get started</a>
                <a class="mx-btn mx-btn-outline mx-btn-lg" href="{{ route('mavira.site.how-it-works') }}">See how it works</a>
            </div>
            <ul class="mv-ticks">
                @foreach (['NDIS focused', 'Secure & private', 'Easy to set up'] as $tick)
                    <li>@include('mavira.site.partials.icon', ['name' => 'check']) {{ $tick }}</li>
                @endforeach
            </ul>
        </div>
        <div class="mv-hero-id">
            <h2>Your Mavira Health ID</h2>
            <div class="mv-hero-id-row">
                @include('mavira.site.partials.qr', ['qrUrl' => route('mavira.site.example')])
                <span>Scan the QR code to access a participant's approved information.</span>
            </div>
            <a class="mx-btn mx-btn-primary" href="{{ route('mavira.site.example') }}">Try a live example</a>
        </div>
    </div>
    <svg class="mv-wave" viewBox="0 0 1440 112" preserveAspectRatio="none" aria-hidden="true"><path d="M600 112C850 98 1040 2 1440 4v108z" fill="#17B4E4"/><path d="M660 112c260-8 470-82 780-72v72z" fill="#0B52CC"/><path d="M0 112h1440v-10C1100 86 800 112 0 108z" fill="#fff"/></svg>
</section>

<section class="mx-sec">
    <div class="mx-wrap">
        <div class="mv-head">
            <span class="mx-eyebrow">Why Mavira Health</span>
            <h2>Built for people who support NDIS participants</h2>
            <p>A secure and affordable information platform that helps participants communicate their needs, stay safe and be more independent.</p>
        </div>
        <div class="mv-grid-4">
            @foreach ([
                ['users', 'Participant first', "Focus on each person's needs, preferences and safety."],
                ['lock', 'Secure & private', 'You control what is shared and who can access it.'],
                ['refresh', 'Always up to date', 'Keep information current as needs and supports change.'],
                ['phone', 'Works anywhere', 'Access information anytime from a phone, tablet or computer.'],
            ] as [$icon, $title, $text])
                <div class="mv-box">
                    <div class="mv-round">@include('mavira.site.partials.icon', ['name' => $icon])</div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-sec" id="how-it-works" style="padding-top:0">
    <div class="mx-wrap">
        <div class="mv-head">
            <span class="mx-eyebrow">How it works</span>
            <h2>Set up in minutes</h2>
            <p>Create a participant profile, choose what to share and give the right people access.</p>
        </div>
        <div class="mv-steps">
            @foreach ([
                ['user-plus', 'Create a profile', 'Add participant details, health and support information.'],
                ['qr', 'Get a QR ID', 'Generate a QR code for an ID card, wristband, key tag or other item.'],
                ['users', 'Give access', 'Invite carers, family or health professionals by email.'],
                ['phone', 'Access on the go', 'Scan the QR code to view the approved information.'],
            ] as [$icon, $title, $text])
                <div class="mv-step">
                    <div class="mv-round">@include('mavira.site.partials.icon', ['name' => $icon])</div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </div>
                @unless ($loop->last)@include('mavira.site.partials.icon', ['name' => 'arrow'])@endunless
            @endforeach
        </div>
    </div>
</section>

<section class="mx-sec" id="features" style="padding-top:0">
    <div class="mx-wrap">
        <div class="mv-feature">
            <div class="mv-feature-pic">
                <div class="mv-phone">
                    <img class="mv-phone-logo" src="{{ config('mavira.brand.logo') }}" alt="">
                    <img class="mv-face" src="/images/mavira/site/example-person.webp" alt="">
                    <small>Participant Profile</small>
                    <strong>Jordan Davis</strong>
                    <ul>
                        @foreach ([['shield', 'Key Information'], ['pill', 'Medications'], ['alert', 'Allergies'], ['heart', 'Support Needs']] as [$icon, $text])
                            <li>@include('mavira.site.partials.icon', ['name' => $icon]) {{ $text }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="mv-feature-text">
                <span class="mx-eyebrow">Features</span>
                <h2>A complete participant profile</h2>
                <p>Store and share important information in one secure place.</p>
                <ul class="mv-checks">
                    @foreach (['Conditions, medications and allergies', 'Emergency contacts', 'Communication preferences', 'Personal care and support needs', 'Behaviour support and care plans', 'Documents and care notes'] as $item)
                        <li>@include('mavira.site.partials.icon', ['name' => 'check']) {{ $item }}</li>
                    @endforeach
                </ul>
                <div class="mx-actions">
                    <a class="mx-btn mx-btn-primary mx-btn-lg" href="{{ route('mavira.site.how-it-works') }}">Explore features</a>
                    <a class="mx-btn mx-btn-outline mx-btn-lg" href="{{ route('mavira.site.example') }}">View example profile</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mx-sec" id="products" style="padding-top:0">
    <div class="mx-wrap">
        <div class="mv-head">
            <span class="mx-eyebrow">Mavira Health ID</span>
            <h2>QR and NFC products for everyday support</h2>
            <p>Practical and durable options to give participants quick, secure access to their information.</p>
        </div>
        @include('mavira.site.partials.products')
    </div>
</section>

<section class="mx-sec mv-uses" id="use-cases">
    <div class="mx-wrap">
        <div class="mv-head">
            <span class="mx-eyebrow">Real-world use</span>
            <h2>Supporting a range of everyday needs</h2>
            <p>Flexible for home, community, clinical and education environments.</p>
        </div>
        <div class="mv-grid-5">
            @foreach ([
                ['youth', 'users', 'Youth & Young Adults', 'Support independence, safety and wellbeing.'],
                ['carers', 'user', 'Carers & Support Workers', 'Quick access to the right information.'],
                ['health-professionals', 'cross', 'Healthcare Professionals', 'View relevant health and support details.'],
                ['families', 'heart', 'Family Members', 'Stay informed and involved in care.'],
                ['responders', 'shield', 'Responders', 'Access important information quickly in an emergency.'],
            ] as [$picture, $icon, $title, $text])
                <div class="mv-use">
                    <img src="/images/mavira/site/{{ $picture }}.webp" alt="" loading="lazy">
                    <div>
                        <div class="mv-round">@include('mavira.site.partials.icon', ['name' => $icon])</div>
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

@php($video = config('mavira.video_url'))
<section class="mx-sec">
    <div class="mx-wrap mv-action">
        <div>
            <span class="mx-eyebrow">See Mavira Health in action</span>
            <h2>How Mavira Health makes a difference</h2>
            <p>{{ $video ? 'Watch a short overview to see' : 'See' }} how Mavira Health helps participants, families and support teams stay connected and prepared.</p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-primary mx-btn-lg" href="{{ $video ?: route('mavira.site.how-it-works') }}" @if ($video) target="_blank" rel="noopener" @endif>{{ $video ? 'Watch the video' : 'See how it works' }}</a>
            </div>
        </div>
        <a class="mv-video" href="{{ $video ?: route('mavira.site.how-it-works') }}" @if ($video) target="_blank" rel="noopener" @endif aria-label="{{ $video ? 'Watch the video' : 'See how it works' }}">
            <img src="/images/mavira/site/in-action.webp" alt="" loading="lazy">
            <span>@include('mavira.site.partials.icon', ['name' => $video ? 'play' : 'heart'])</span>
        </a>
    </div>
</section>

<section class="mx-sec" style="padding-top:0">
    <div class="mx-wrap">
        <div class="mv-head" style="margin-bottom:22px">
            <span class="mx-eyebrow">Made for</span>
            <h2 style="font-size:26px;margin:0">Organisations and teams who support people</h2>
        </div>
        <div class="mv-sectors">
            @foreach ([['shield', 'NDIS Providers'], ['users', 'Disability Services'], ['cross', 'Health Services'], ['heart', 'Community Support'], ['school', 'Education & Youth Services']] as [$icon, $text])
                <div class="mv-sector">@include('mavira.site.partials.icon', ['name' => $icon]) {{ $text }}</div>
            @endforeach
        </div>
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
