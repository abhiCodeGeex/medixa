@php
    $howTo = $howToLinks ?? [];
    $register = url('/portal/register');
@endphp

<header class="mkt__header">
    <div class="mkt__container mkt__header-inner">
        <a class="mkt__brand" href="{{ route('marketing.home') }}" aria-label="Mavira Health home">
            <img src="{{ asset('images/logo.png') }}" alt="Mavira Health">
        </a>
        <nav class="mkt__nav" aria-label="Primary">
            <a class="mkt__nav-link" href="{{ url('/voclogin') }}">VOCC Login</a>
            <a class="mkt__nav-link" href="{{ route('marketing.pricing') }}">Pricing</a>
            <a class="mkt__nav-link" href="{{ route('marketing.contact') }}">Contact us</a>
            <div class="mkt__dropdown">
                {{-- Legacy: "How to" only opens its menu; it is not a link. A tap toggles it on touch screens. --}}
                <button type="button" class="mkt__nav-link" aria-haspopup="true" aria-expanded="false"
                        onclick="var m = this.nextElementSibling; if (m) { m.dataset.open = m.dataset.open === 'true' ? 'false' : 'true'; this.setAttribute('aria-expanded', m.dataset.open); }">How to ▾</button>
                @if (!empty($howTo))
                    <ul class="mkt__dropdown-menu">
                        @foreach ($howTo as $howto)
                            <li><a href="{{ $howto['url'] }}" data-video="{{ $howto['url'] }}">{{ $howto['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </nav>
        <div class="mkt__actions">
            <button type="button" class="btn btn-ghost" data-open-login>Login</button>
            <a class="btn btn-primary" href="{{ $register }}">Get started free</a>
        </div>
        <button type="button" class="mkt__hamburger" data-toggle-nav aria-label="Open menu" aria-expanded="false" aria-controls="mkt-mobile-nav">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
    <div class="mkt__mobile-nav" id="mkt-mobile-nav">
        <div class="mkt__container">
            <a href="{{ url('/voclogin') }}">VOCC Login</a>
            <a href="{{ route('marketing.pricing') }}">Pricing</a>
            <a href="{{ route('marketing.contact') }}">Contact us</a>
            @if (!empty($howTo))
                <details>
                    <summary>How to</summary>
                    <ul>
                        @foreach ($howTo as $howto)
                            <li><a href="{{ $howto['url'] }}" data-video="{{ $howto['url'] }}">{{ $howto['title'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @else
                <a href="{{ route('marketing.how-to') }}">How to</a>
            @endif
            <div class="mkt__mobile-cta">
                <button type="button" class="btn btn-secondary" data-open-login>Login</button>
                <a class="btn btn-primary" href="{{ $register }}">Get started free</a>
            </div>
        </div>
    </div>
</header>
