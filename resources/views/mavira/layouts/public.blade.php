{{--
    Mavira Health public layout: marketing pages, auth pages, public scan / emergency view.
    @section('title'), @section('content'), optional @section('description'), @push('styles').
--}}
@php
    $mvHome = route('marketing.home');
    $mvMenu = [
        'Solutions' => [
            ['Participant profiles', $mvHome.'#features'],
            ['QR & NFC products', route('mavira.site.id-wristband')],
            ['Who it is for', $mvHome.'#use-cases'],
            ['For NDIS providers', route('mavira.site.ndis-providers')],
        ],
        'Pricing' => route('mavira.site.pricing'),
        'Resources' => [
            ['How it works', route('mavira.site.how-it-works')],
            ['Example profile', route('mavira.site.example')],
            ['FAQs', route('mavira.site.resources')],
        ],
        'About' => [
            ['About Mavira Health', route('mavira.site.about')],
            ['Security', route('mavira.site.security')],
            ['Contact us', route('mavira.site.contact')],
        ],
    ];
    $mvFooter = [
        'Solutions' => [
            ['Participant Profiles', $mvHome.'#features'],
            ['QR & NFC Access', route('mavira.site.how-it-works')],
            ['ID Products', route('mavira.site.id-wristband')],
            ['Use Cases', $mvHome.'#use-cases'],
            ['Pricing', route('mavira.site.pricing')],
        ],
        'Resources' => [
            ['How it Works', route('mavira.site.how-it-works')],
            ['FAQs', route('mavira.site.resources')],
            ['Example Profile', route('mavira.site.example')],
            ['NDIS Information', route('mavira.site.ndis-providers')],
        ],
        'Company' => [
            ['About Mavira Health', route('mavira.site.about')],
            ['Security', route('mavira.site.security')],
            ['Privacy Policy', route('mavira.site.privacy')],
            ['Terms of Use', route('mavira.site.terms')],
            ['Contact Us', route('mavira.site.contact')],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('mavira.brand.tagline')) · {{ config('mavira.brand.name') }}</title>
    <meta name="description" content="@yield('description', 'Mavira Health connects authorised carers, support workers, healthcare professionals and families to the information they need.')">
    <link rel="icon" href="{{ config('mavira.brand.icon') }}" type="image/svg+xml">
    @include('mavira.layouts.partials.styles')
    <style>
        body.mx-public { background: #fff; display: flex; flex-direction: column; min-height: 100vh; }
        body.mx-public > .mx-pub-main { flex: 1 0 auto; min-height: 60vh; }
        .mx-auth { max-width: 440px; margin: 48px auto; padding: 0 16px; }
        .mx-auth .mx-card { padding: 32px; box-shadow: 0 10px 30px rgba(16, 44, 63, .08); }
        .mx-auth h1 { font-size: 26px; }
        .mx-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        .mv-ic { width: 1.25em; height: 1.25em; flex: none; display: block; }

        .mx-pub-header { border-bottom: 1px solid var(--mx-line); background: #fff; position: relative; z-index: 30; }
        .mx-pub-header .mx-wrap { display: flex; align-items: center; min-height: 80px; gap: 26px; }
        .mv-logo img { height: 46px; display: block; }
        .mv-menu { display: flex; align-items: center; flex: 1; gap: 6px; padding-left: 20px; border-left: 1px solid var(--mx-line); }
        .mv-menu a, .mv-menu summary { color: #0B1F55; text-decoration: none; font-size: 15px; font-weight: 600; padding: 9px 12px; border-radius: 9px; cursor: pointer; }
        .mv-menu a:not(.mx-btn):hover, .mv-menu summary:hover { background: var(--mx-soft); color: var(--mx-blue); }
        .mv-menu summary { display: flex; align-items: center; gap: 5px; list-style: none; }
        .mv-menu summary::-webkit-details-marker { display: none; }
        .mv-menu summary .mv-ic { width: 15px; height: 15px; }
        .mv-menu details { position: relative; }
        .mv-menu details[open] summary .mv-ic { transform: rotate(180deg); }
        .mv-drop { position: absolute; top: calc(100% + 8px); left: 0; min-width: 220px; background: #fff; border: 1px solid var(--mx-line); border-radius: 14px; padding: 8px; box-shadow: 0 16px 36px rgba(11, 31, 85, .14); }
        .mv-drop a { display: block; font-weight: 500; }
        .mv-menu-end { margin-left: auto; display: flex; align-items: center; gap: 8px; }
        .mv-menu .mx-btn, .mv-menu .mx-btn:hover { color: #fff; padding: 11px 22px; border-radius: 999px; }
        .mv-menu .mx-btn-primary { background: linear-gradient(95deg, #0A84AC, #0B52CC); }
        .mv-burger { display: none; margin-left: auto; background: none; border: 1px solid var(--mx-line); border-radius: 10px; padding: 8px; color: #0B1F55; cursor: pointer; font-size: 19px; }

        .mx-pub-footer { background: #061A45; color: #B9C8E4; padding: 46px 0 30px; font-size: 14px; }
        .mv-foot { display: grid; grid-template-columns: 1.7fr 1fr 1fr 1fr; gap: 34px; }
        .mv-foot img { height: 46px; display: block; margin-bottom: 14px; }
        .mv-foot p { margin: 0; max-width: 290px; line-height: 1.6; }
        .mv-foot h2 { color: #fff; font-size: 15px; margin: 0 0 12px; }
        .mv-foot ul { list-style: none; margin: 0; padding: 0; }
        .mv-foot li { margin-bottom: 9px; }
        .mx-pub-footer a { color: #B9C8E4; text-decoration: none; }
        .mx-pub-footer a:hover { color: #fff; text-decoration: underline; }
        .mv-foot-end { border-top: 1px solid rgba(255, 255, 255, .13); margin-top: 30px; padding-top: 18px; font-size: 13px; }

        @media (max-width: 960px) {
            .mx-pub-header .mx-wrap { flex-wrap: wrap; min-height: 68px; gap: 0; }
            .mv-logo img { height: 40px; }
            .mv-burger { display: block; }
            .mv-menu { display: none; flex: 0 0 100%; flex-direction: column; align-items: stretch; border: 0; padding: 6px 0 16px; gap: 2px; }
            .mv-menu.is-open { display: flex; }
            .mv-menu summary { justify-content: space-between; }
            .mv-drop { position: static; border: 0; box-shadow: none; padding: 0 0 6px 14px; }
            .mv-menu-end { margin: 8px 0 0; flex-direction: column; align-items: stretch; }
            .mv-foot { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .mv-foot > :first-child { grid-column: 1 / -1; }
            .mx-auth { margin: 24px auto; }
            .mx-auth .mx-card { padding: 22px 18px; }
        }
        @media (max-width: 520px) { .mv-foot { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 420px) { .mx-wrap { padding: 0 16px; } }
    </style>
    @stack('styles')
</head>
<body class="mx-public">
<header class="mx-pub-header">
    <div class="mx-wrap">
        <a class="mv-logo" href="{{ $mvHome }}" aria-label="{{ config('mavira.brand.name') }} home"><img src="{{ config('mavira.brand.logo') }}" alt="{{ config('mavira.brand.name') }}" width="253" height="46" style="width:auto"></a>
        <button class="mv-burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="mv-menu">@include('mavira.site.partials.icon', ['name' => 'menu'])</button>
        <nav class="mv-menu" id="mv-menu" aria-label="Main">
            @foreach ($mvMenu as $label => $links)
                @if (is_string($links))
                    <a href="{{ $links }}">{{ $label }}</a>
                @else
                    <details name="mv-menu">
                        <summary>{{ $label }} @include('mavira.site.partials.icon', ['name' => 'chevron'])</summary>
                        <div class="mv-drop">
                            @foreach ($links as [$text, $href])<a href="{{ $href }}">{{ $text }}</a>@endforeach
                        </div>
                    </details>
                @endif
            @endforeach
            <div class="mv-menu-end">
                @auth
                    <a class="mx-btn mx-btn-primary" href="{{ url('/care') }}">My dashboard</a>
                @else
                    <a href="{{ route('mavira.login') }}">Login</a>
                    <a class="mx-btn mx-btn-primary" href="{{ route('mavira.register') }}">Get started</a>
                @endauth
            </div>
        </nav>
    </div>
</header>
<main class="mx-pub-main">
    @yield('content')
</main>
<footer class="mx-pub-footer">
    <div class="mx-wrap">
        <div class="mv-foot">
            <div>
                <img src="{{ config('mavira.brand.logo_white') }}" alt="{{ config('mavira.brand.name') }}" width="253" height="46" style="width:auto">
                <p>A secure participant information platform for NDIS providers, carers, families and health professionals.</p>
            </div>
            @foreach ($mvFooter as $heading => $links)
                <div>
                    <h2>{{ $heading }}</h2>
                    <ul>@foreach ($links as [$text, $href])<li><a href="{{ $href }}">{{ $text }}</a></li>@endforeach</ul>
                </div>
            @endforeach
        </div>
        <div class="mv-foot-end">© {{ now()->year }} {{ config('mavira.brand.name') }} · {{ preg_replace('#^https?://#', '', config('mavira.website')) }}</div>
    </div>
</footer>
<script>
    (function () {
        var menu = document.getElementById('mv-menu'), burger = document.querySelector('.mv-burger');
        var drops = menu.querySelectorAll('details');
        function closeAll(except) { drops.forEach(function (d) { if (d !== except) { d.open = false; } }); }
        burger.addEventListener('click', function () {
            burger.setAttribute('aria-expanded', menu.classList.toggle('is-open') ? 'true' : 'false');
        });
        drops.forEach(function (d) { d.addEventListener('toggle', function () { if (d.open) { closeAll(d); } }); });
        document.addEventListener('click', function (e) {
            if (! e.target.closest('.mv-menu details')) { closeAll(); }
            if (e.target.closest('.mv-menu a')) { closeAll(); menu.classList.remove('is-open'); burger.setAttribute('aria-expanded', 'false'); }
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(); } });
    })();
</script>
@include('mavira.layouts.partials.confirm')
</body>
</html>
