<!DOCTYPE HTML>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Mavira Health')</title>
    <meta name="description" content="@yield('meta_description', 'Mavira Health — QR code generator and mobile engagement platform.')">
    <link rel="icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/marketing.css') }}?v=11">
    @stack('head')
</head>
<body class="mkt">
<a class="mkt__skip-link" href="#main">Skip to content</a>

{{-- Header, footer and overlays are shared with the portal register page (legacy showed the
     site header and footer around registration). --}}
@include('marketing.partials.site-header')

<main id="main">
    @yield('content')
</main>

@include('marketing.partials.site-footer')

@include('marketing.partials.site-overlays')
@stack('scripts')
@include('filament.hooks.themed-dialog')
</body>
</html>
