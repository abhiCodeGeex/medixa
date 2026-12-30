{{--
    Owner panel shell (client mock): white header with logo, service tags and today's date; blue
    main menu; patient search bar; page; footer. Included by mavira.layouts.app for owner logins.
    Pages either use the normal title / subheading / header_actions / content sections, or define
    'owner_page' to fill the whole area themselves (the patient profile does).
--}}
@php
    $mainNav = [
        ['Dashboard', 'mavira.dashboard', 'i-home', ['mavira.dashboard']],
        ['Patients', 'mavira.patients.index', 'i-users', ['mavira.patients.*']],
        ['Access & Permissions', 'mavira.users.index', 'i-lock', ['mavira.users.*']],
        ['Reports', 'mavira.reports.index', 'i-bars', ['mavira.reports.*']],
        ['Settings', 'mavira.settings', 'i-gear', ['mavira.settings', 'mavira.settings.*']],
    ];
    $moreNav = array_values(array_filter([
        ['Care notes', 'mavira.care-notes.index'],
        ['Devices', 'mavira.devices.index'],
        config('mavira.features.alerts_page', false) ? ['Alerts', 'mavira.alerts.index'] : null,
        config('mavira.features.orders', false) ? ['Orders', 'mavira.orders.index'] : null,
        ['Notifications', 'mavira.notifications.index'],
    ], fn ($item) => $item !== null && Route::has($item[1])));
    $today = now()->format('j F Y');
@endphp
@include('mavira.layouts.partials.owner-icons')

<header class="mxo-header">
    <a class="mxo-logo" href="{{ route('mavira.dashboard') }}" aria-label="{{ config('mavira.brand.name') }} dashboard">
        <img src="{{ config('mavira.brand.icon') }}" alt="" width="44" height="44">
        <span><span class="mxo-logo-name">Mavira <b>Health</b></span><span class="mxo-logo-tag">{{ config('mavira.brand.tagline') }}</span></span>
    </a>
    <span class="mxo-divider" aria-hidden="true"></span>
    <div class="mxo-tags"><span>NDIS Disability Support</span><i aria-hidden="true"></i><span>Behavioural Health</span><i aria-hidden="true"></i><span>Youth Support Services</span></div>
    <div class="mxo-date"><svg width="22" height="22" aria-hidden="true"><use href="#i-cal"/></svg>{{ $today }}</div>
</header>

<nav class="mxo-nav" aria-label="Main menu">
    <input type="checkbox" id="mxo-navtoggle" class="mxo-navtoggle" hidden>
    <label for="mxo-navtoggle" class="mxo-burger" aria-label="Menu"><svg width="22" height="22" aria-hidden="true"><use href="#i-menu"/></svg></label>
    <div class="mxo-navlinks">
        @foreach ($mainNav as [$label, $routeName, $icon, $patterns])
            @if (Route::has($routeName))
                <a href="{{ route($routeName) }}" @class(['is-active' => request()->routeIs(...$patterns)]) @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <svg width="20" height="20" aria-hidden="true"><use href="#{{ $icon }}"/></svg>{{ $label }}
                </a>
            @endif
        @endforeach
    </div>
    <div class="mxo-nav-right">
        @if ($bellOn)
            @include('mavira.layouts.partials.bell', ['unread' => $bellUnread, 'items' => $bellItems])
        @endif
        <details class="mxo-menu">
            <summary><svg width="18" height="18" aria-hidden="true"><use href="#i-user"/></svg>{{ auth()->user()->name }}<svg width="14" height="14" aria-hidden="true"><use href="#i-down"/></svg></summary>
            <div class="mxo-menu-pop">
                @foreach ($moreNav as [$label, $routeName])
                    <a href="{{ route($routeName) }}">{{ $label }}</a>
                @endforeach
                <hr>
                <form method="post" action="{{ route('mavira.logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </div>
        </details>
    </div>
</nav>

<div class="mxo-searchbar">
    <div class="mxo-searchbar-title"><svg width="30" height="30" aria-hidden="true"><use href="#i-users"/></svg>Patient Search</div>
    <form class="mxo-search" method="get" action="{{ route('mavira.patients.index') }}" role="search">
        <input type="search" name="q" value="{{ request()->routeIs('mavira.patients.index') ? request('q') : '' }}" placeholder="Search by name, Patient ID or number..." aria-label="Search patients by name, Patient ID or number">
        <button type="submit" aria-label="Search"><svg width="20" height="20" aria-hidden="true"><use href="#i-search"/></svg></button>
    </form>
    @if (Route::has('mavira.patients.create'))
        <a class="mxo-newbtn" href="{{ route('mavira.patients.create') }}"><svg width="18" height="18" aria-hidden="true"><use href="#i-plus"/></svg>New Patient</a>
    @endif
</div>

<main class="mxo-body">
    @hasSection('owner_page')
        @include('mavira.layouts.partials.flash')
        @yield('owner_page')
    @else
        <div class="mxo-page">
            <div class="mx-page-head">
                <div>
                    <h1>@hasSection('heading') @yield('heading') @else @yield('title', 'Dashboard') @endif</h1>
                    @hasSection('subheading')<p class="mx-muted">@yield('subheading')</p>@endif
                </div>
                <div class="mx-head-actions">@yield('header_actions')</div>
            </div>
            @include('mavira.layouts.partials.flash')
            @yield('content')
        </div>
    @endif
</main>

<footer class="mxo-footer">
    <a class="mxo-logo" href="{{ route('mavira.dashboard') }}" aria-label="{{ config('mavira.brand.name') }}">
        <img src="{{ config('mavira.brand.icon') }}" alt="" width="36" height="36">
        <span><span class="mxo-logo-name">Mavira <b>Health</b></span><span class="mxo-logo-tag">{{ config('mavira.brand.tagline') }}</span></span>
    </a>
    <div class="mxo-footer-items">
        <span><svg width="15" height="15" aria-hidden="true"><use href="#i-shield"/></svg>Secure &amp; Private</span><i aria-hidden="true"></i>
        <span>NDIS Focused</span><i aria-hidden="true"></i>
        <span>{{ $today }}</span>
    </div>
</footer>
