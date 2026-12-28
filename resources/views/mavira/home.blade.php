{{-- Mavira Health home page ("/" when config('mavira.home_page') === 'mavira'). Follows the client's homepage mockup. --}}
@extends('mavira.layouts.public')

@section('title', 'Trusted information. Healthier lives.')

@push('styles')
    @include('mavira.site.partials.styles')
@endpush

@section('content')
<section class="mx-hero">
    <div class="mx-wrap mx-split">
        <div>
            <h1><span>Trusted information.</span> <span class="mx-blue">Healthier lives.</span></h1>
            <p class="mx-lead">Secure patient information for the people who provide care.</p>
            <p class="mx-copy">Mavira Health connects authorised carers, support workers, healthcare professionals and families to the information they need — when they need it.</p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-primary mx-btn-lg" href="{{ route('mavira.register') }}">Create a profile</a>
                <a class="mx-btn mx-btn-outline mx-btn-lg" href="{{ route('mavira.site.how-it-works') }}">See how it works</a>
            </div>

            @auth
            <div class="mx-login-card" id="login">
                <h2>Welcome back, {{ auth()->user()->name }}</h2>
                <p class="mx-muted" style="margin:0 0 14px">You're logged in. Open your dashboard to see your patients, alerts and care notes.</p>
                <a class="mx-btn mx-btn-primary" href="{{ url('/care') }}">Go to my dashboard</a>
            </div>
            @else
            <div class="mx-login-card" id="login">
                <h2>Already using Mavira Health? Log in</h2>
                @if ($errors->any())
                    <div class="mx-errors">{{ $errors->first() }}</div>
                @endif
                <form method="post" action="{{ route('mavira.login.submit') }}">
                    @csrf
                    <div class="mx-login-row">
                        <div class="mx-field">
                            <label for="email">Email</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="username">
                        </div>
                        <div class="mx-field">
                            <label for="password">Password</label>
                            <input type="password" name="password" id="password" required autocomplete="current-password">
                        </div>
                    </div>
                    <button type="submit" class="mx-btn mx-btn-primary">Log in</button>
                    <a class="mx-small" style="margin-left:12px" href="{{ route('mavira.password.request') }}">Forgot password?</a>
                </form>
            </div>
            @endauth
        </div>

        <div>
            <div class="mx-id-card">
                <div>
                    <div class="mx-id-label">MAVIRA HEALTH ID</div>
                    <strong>Alex Smith</strong>
                    <span class="mx-muted">Patient</span>
                </div>
                @include('mavira.site.partials.qr')
            </div>
            <div class="mx-scan-card">
                <div class="mx-site-url">{{ preg_replace('#^https?://#', '', config('mavira.website')) }}</div>
                <p>Scan to securely access patient information</p>
                <div class="mx-scan-inner">
                    <strong>Alex Smith</strong>
                    <small>✓ Profile verified</small>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mx-sec" id="how-it-works">
    <div class="mx-wrap">
        <div class="mx-center">
            <span class="mx-eyebrow">How it works</span>
            <h2>Simple to access. <span class="mx-blue">Powerful for care.</span></h2>
        </div>
        <div class="mx-grid-3" style="margin-top:28px">
            <div class="mx-step"><div class="mx-num">01 SCAN</div><h3>Scan the QR code</h3><p>Scan the QR code on a patient's Mavira Health ID card or wristband with any phone camera.</p></div>
            <div class="mx-step"><div class="mx-num">02 TAP</div><h3>Tap the wristband</h3><p>Tap an NFC-enabled Mavira Health wristband against a phone to open the same secure profile.</p></div>
            <div class="mx-step"><div class="mx-num">03 SUPPORT</div><h3>Give better care</h3><p>Authorised people see the information appropriate to their role, so care is safer and more consistent.</p></div>
        </div>
    </div>
</section>

<section class="mx-sec mx-sec-soft">
    <div class="mx-wrap mx-split">
        <div>
            <span class="mx-eyebrow">Patient profile</span>
            <h2>One patient. One secure profile. <span class="mx-blue">Everything important, in one place.</span></h2>
            <p class="mx-copy">Emergency details, medications, support needs and care notes live in a single encrypted profile. Emergency information can be seen by scanning, even without logging in. Everything else is shown only to people the patient or their provider has authorised.</p>
            <div class="mx-card" style="margin-top:22px">
                <span class="mx-eyebrow">Role-based access</span>
                <h3 style="margin:0">Everyone sees what they need.</h3>
                <div class="mx-chips">
                    <span class="mx-chip">Owner</span>
                    <span class="mx-chip">Doctor</span>
                    <span class="mx-chip">Carer</span>
                    <span class="mx-chip">Family</span>
                </div>
            </div>
        </div>
        <div class="mx-card" style="margin:0">
            <div class="mx-profile-row"><strong style="font-size:20px">Alex Smith</strong><span class="mx-dot-ok">● Profile active</span></div>
            <div class="mx-profile-row"><span>Allergies</span><span class="mx-warn-txt">⚠ Penicillin</span></div>
            <div class="mx-profile-row"><span>Red Alerts</span><span class="mx-muted">Critical alerts and safety information</span></div>
            <div class="mx-profile-row"><span>Care notes</span><span class="mx-muted">12 recent care notes</span></div>
        </div>
    </div>
</section>

<section class="mx-sec">
    <div class="mx-wrap mx-split">
        <div>
            <span class="mx-eyebrow">ID &amp; wristband</span>
            <h2>One ID. Two ways to connect. <span class="mx-blue">QR + NFC built into a simple patient wristband.</span></h2>
            <p class="mx-lead">Scan it. Tap it. Access it.</p>
            <p class="mx-copy"><a href="{{ config('mavira.website') }}">{{ config('mavira.website') }}</a></p>
            <div class="mx-actions">
                <a class="mx-btn mx-btn-soft" href="{{ route('mavira.site.id-wristband') }}">About the ID card and wristband</a>
            </div>
        </div>
        @include('mavira.site.partials.wristband')
    </div>
</section>

@include('mavira.site.partials.cta')
@endsection
