{{--
    Medixa care app layout (sidebar + content), matches the dashboard mockup.
    Usage: @extends('medixa.layouts.app') @section('title', '...') @section('content') ... @endsection
    Optional: @section('header_actions') for buttons top-right; @push('styles') / @push('scripts').
    Shared classes: .mx-card .mx-btn .mx-btn-primary .mx-btn-soft .mx-btn-danger .mx-badge(-ok|-warn|-muted)
    .mx-table .mx-field .mx-grid-2 .mx-grid-3 .mx-stat .mx-muted .mx-flash .mx-errors .mx-page-head
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('medixa.brand.name') }}</title>
    <link rel="icon" href="{{ config('medixa.brand.icon') }}" type="image/svg+xml">
    @include('medixa.layouts.partials.styles')
    @stack('styles')
</head>
<body class="mx-body">
@php
    $nav = [
        ['Dashboard', 'medixa.dashboard'],
        ['Participants', 'medixa.participants.index'],
        ['Care notes', 'medixa.care-notes.index'],
        ['Alerts', 'medixa.alerts.index'],
        ['Team', 'medixa.team.index'],
        ['Access', 'medixa.access.index'],
        ['Devices', 'medixa.devices.index'],
        ['Orders', 'medixa.orders.index'],
        ['Reports', 'medixa.reports.index'],
        ['Settings', 'medixa.settings'],
    ];
    // Access, Devices, Orders and Reports only work for participants you manage (Manager, directly or
    // through your team). Family, support workers and clinicians don't see menu items that would be empty.
    // Team is for providers: shown to managers, and to anyone already in an organisation (to see it or leave it).
    $hidden = [];
    $managesAny = auth()->check() && \App\Models\Medixa\Participant::query()->managedBy(auth()->user())->exists();
    if (! $managesAny) {
        $hidden = ['medixa.access.index', 'medixa.devices.index', 'medixa.orders.index', 'medixa.reports.index'];
        if (! (auth()->check() && \App\Models\Medixa\Organisation::currentFor(auth()->user()))) {
            $hidden[] = 'medixa.team.index';
        }
    }
    $nav = array_values(array_filter($nav, fn (array $item): bool => ! in_array($item[1], $hidden, true)));
@endphp
<input type="checkbox" id="mx-nav-toggle" class="mx-nav-toggle" aria-hidden="true">
<aside class="mx-sidebar">
    <a href="{{ Route::has('medixa.dashboard') ? route('medixa.dashboard') : url('/care') }}" class="mx-brand">
        <span class="mx-brand-name">medixa</span>
        <span class="mx-brand-tag">Trusted Information.</span>
    </a>
    <nav class="mx-nav">
        @foreach ($nav as [$label, $routeName])
            @if (Route::has($routeName))
                @php
                    $base = \Illuminate\Support\Str::beforeLast($routeName, '.');
                    // "medixa.participants.index" also lights up for medixa.participants.*;
                    // single-page items (dashboard, settings) only for themselves and their sub-routes.
                    $active = request()->routeIs($routeName, $routeName.'.*')
                        || (str_ends_with($routeName, '.index') && request()->routeIs($base.'.*'));
                @endphp
                @php
                    $badge = $routeName === 'medixa.alerts.index' && auth()->check()
                        ? auth()->user()->unreadNotifications()->where('type', \App\Notifications\Medixa\ParticipantAlert::class)->count()
                        : 0;
                @endphp
                <a href="{{ route($routeName) }}" @class(['mx-nav-link', 'is-active' => $active])>{{ $label }}@if ($badge > 0) <span class="mx-nav-badge" aria-label="{{ $badge }} unread">{{ $badge > 99 ? '99+' : $badge }}</span>@endif</a>
            @endif
        @endforeach
    </nav>
    <div class="mx-sidebar-foot">
        <div class="mx-user">{{ auth()->user()?->name }}</div>
        <form method="post" action="{{ route('medixa.logout') }}">
            @csrf
            <button type="submit" class="mx-link-btn">Sign out</button>
        </form>
        <div class="mx-site">medixa.com.au</div>
    </div>
</aside>
<label for="mx-nav-toggle" class="mx-nav-scrim" aria-hidden="true"></label>

<main class="mx-main">
    <label for="mx-nav-toggle" class="mx-burger" aria-label="Menu">☰</label>
    <div class="mx-page-head">
        <div>
            <h1>@yield('heading', View::getSection('title', 'Dashboard'))</h1>
            @hasSection('subheading')<p class="mx-muted">@yield('subheading')</p>@endif
        </div>
        <div class="mx-head-actions">@yield('header_actions')</div>
    </div>

    @if (session('status'))
        <div class="mx-flash" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mx-errors" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @yield('content')
</main>
@stack('scripts')
</body>
</html>
