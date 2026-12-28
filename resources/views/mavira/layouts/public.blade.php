{{--
    Mavira Health public layout: marketing pages, auth pages, public scan / emergency view.
    @section('title'), @section('content'), optional @section('description'), @push('styles').
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('mavira.brand.tagline')) · {{ config('mavira.brand.name') }}</title>
    <meta name="description" content="@yield('description', 'Mavira Health connects authorised carers, support workers, healthcare professionals and families to the patient information they need.')">
    <link rel="icon" href="{{ config('mavira.brand.icon') }}" type="image/svg+xml">
    @include('mavira.layouts.partials.styles')
    <style>
        body.mx-public { background: #fff; display: flex; flex-direction: column; min-height: 100vh; }
        body.mx-public > .mx-pub-main { flex: 1 0 auto; }
        .mx-pub-nav a:not(.mx-btn):hover { color: var(--mx-blue); }
        .mx-auth .mx-card { padding: 32px; box-shadow: 0 10px 30px rgba(16, 44, 63, .08); }
        .mx-auth h1 { font-size: 26px; }
        @media (max-width: 860px) { .mx-pub-nav { gap: 14px; } .mx-auth { margin: 24px auto; } .mx-auth .mx-card { padding: 22px 18px; } }
        .mx-pub-header { border-bottom: 1px solid var(--mx-line); background: #fff; }
        .mx-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        .mx-pub-header .mx-wrap { display: flex; align-items: center; justify-content: space-between; min-height: 76px; gap: 16px; flex-wrap: wrap; }
        .mx-pub-header img { height: 42px; display: block; }
        .mx-pub-nav { display: flex; gap: 22px; align-items: center; flex-wrap: wrap; }
        .mx-pub-nav a { color: var(--mx-navy); text-decoration: none; font-size: 14px; }
        .mx-pub-nav a.mx-btn { color: #fff; }
        .mx-pub-footer { background: #102c3f; color: #b9cad6; padding: 32px 0; font-size: 14px; margin-top: 0; }
        .mx-pub-footer a { color: #b9cad6; }
        .mx-pub-footer strong { color: var(--mx-teal); font-size: 20px; display: block; margin-bottom: 8px; }
        .mx-pub-main { min-height: 60vh; }
        .mx-auth { max-width: 440px; margin: 48px auto; padding: 0 16px; }
    </style>
    @stack('styles')
</head>
<body class="mx-public">
<header class="mx-pub-header">
    <div class="mx-wrap">
        <a href="{{ route('marketing.home') }}" aria-label="{{ config('mavira.brand.name') }} home"><img src="{{ config('mavira.brand.logo') }}" alt="{{ config('mavira.brand.name') }}"></a>
        <nav class="mx-pub-nav">
            @foreach ([['How it works', 'mavira.site.how-it-works'], ['For NDIS providers', 'mavira.site.ndis-providers'], ['ID & wristband', 'mavira.site.id-wristband'], ['Security', 'mavira.site.security'], ['Resources', 'mavira.site.resources']] as [$label, $name])
                @if (Route::has($name))<a href="{{ route($name) }}">{{ $label }}</a>@endif
            @endforeach
            @auth
                <a class="mx-btn mx-btn-primary" href="{{ url('/care') }}">My dashboard</a>
            @else
                <a href="{{ route('mavira.login') }}">Log in</a>
                <a class="mx-btn mx-btn-primary" href="{{ route('mavira.register') }}">Get started</a>
            @endauth
        </nav>
    </div>
</header>
<main class="mx-pub-main">
    @yield('content')
</main>
<footer class="mx-pub-footer">
    <div class="mx-wrap">
        <strong>{{ config('mavira.brand.name') }}</strong>
        <div>{{ config('mavira.brand.tagline') }}</div>
        <div style="margin-top:10px">
            @foreach ([['Privacy', 'mavira.site.privacy'], ['Terms', 'mavira.site.terms'], ['Security', 'mavira.site.security'], ['Contact', 'mavira.site.contact']] as [$label, $name])
                @if (Route::has($name))<a href="{{ route($name) }}">{{ $label }}</a> · @endif
            @endforeach
            <span>{{ preg_replace('#^https?://#', '', config('mavira.website')) }}</span>
        </div>
    </div>
</footer>
@include('mavira.layouts.partials.confirm')
</body>
</html>
