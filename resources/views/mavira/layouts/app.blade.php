{{--
    Mavira Health care app layout (sidebar + content), matches the dashboard mockup.
    Usage: @extends('mavira.layouts.app') @section('title', '...') @section('content') ... @endsection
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
    <title>@yield('title', 'Dashboard') · {{ config('mavira.brand.name') }}</title>
    <link rel="icon" href="{{ config('mavira.brand.icon') }}" type="image/svg+xml">
    @include('mavira.layouts.partials.styles')
    @php $ownerShell = auth()->check() && auth()->user()->isCareOwner(); @endphp
    @if ($ownerShell)
        @include('mavira.layouts.partials.owner-styles')
    @endif
    @stack('styles')
</head>
<body class="{{ $ownerShell ? 'mxo' : 'mx-body' }}">
@php
    // Owners: their patients, users, devices, orders and reports. Users (Family / Carer / Doctor):
    // the patients assigned to them, care notes and their own settings. Orders and the Alerts page
    // only show while switched on (config mavira.features.*); notifications are under the bell.
    $isOwner = auth()->check() && auth()->user()->isCareOwner();
    $nav = $isOwner ? [
        ['Dashboard', 'mavira.dashboard'],
        ['Patients', 'mavira.patients.index'],
        ['Users', 'mavira.users.index'],
        ['Care notes', 'mavira.care-notes.index'],
        ['Alerts', 'mavira.alerts.index'],
        ['Devices', 'mavira.devices.index'],
        ['Orders', 'mavira.orders.index'],
        ['Reports', 'mavira.reports.index'],
        ['Settings', 'mavira.settings'],
    ] : [
        ['Dashboard', 'mavira.dashboard'],
        ['Patients', 'mavira.patients.index'],
        ['Care notes', 'mavira.care-notes.index'],
        ['Alerts', 'mavira.alerts.index'],
        ['Settings', 'mavira.settings'],
    ];
    $hidden = array_merge(
        config('mavira.features.alerts_page', false) ? [] : ['mavira.alerts.index'],
        config('mavira.features.orders', false) ? [] : ['mavira.orders.index'],
    );
    $nav = array_values(array_filter($nav, fn (array $item): bool => ! in_array($item[1], $hidden, true)));

    // The bell: unread count + latest notifications of the signed-in account.
    $bellOn = auth()->check() && Route::has('mavira.notifications.index');
    $bellUnread = $bellOn ? \App\Http\Controllers\Mavira\NotificationController::unreadCount(auth()->user()) : 0;
    $bellItems = $bellOn ? \App\Http\Controllers\Mavira\NotificationController::latest(auth()->user()) : collect();
@endphp
@if ($ownerShell)
    {{-- Owners: the client's panel design (header, blue menu, patient search, footer). --}}
    @include('mavira.layouts.partials.owner-shell')
@else
<input type="checkbox" id="mx-nav-toggle" class="mx-nav-toggle" aria-hidden="true">
<aside class="mx-sidebar">
    <a href="{{ Route::has('mavira.dashboard') ? route('mavira.dashboard') : url('/care') }}" class="mx-brand">
        <span class="mx-brand-name">mavira <span>health</span></span>
        <span class="mx-brand-tag">{{ config('mavira.brand.tagline') }}</span>
    </a>
    <nav class="mx-nav">
        @foreach ($nav as [$label, $routeName])
            @if (Route::has($routeName))
                @php
                    $base = \Illuminate\Support\Str::beforeLast($routeName, '.');
                    // "mavira.patients.index" (Patients) also lights up for mavira.patients.*;
                    // single-page items (dashboard, settings) only for themselves and their sub-routes.
                    $active = request()->routeIs($routeName, $routeName.'.*')
                        || (str_ends_with($routeName, '.index') && request()->routeIs($base.'.*'));
                @endphp
                @php
                    $badge = $routeName === 'mavira.alerts.index' && auth()->check()
                        ? auth()->user()->unreadNotifications()->where('type', \App\Notifications\Mavira\PatientAlert::class)->count()
                        : 0;
                @endphp
                <a href="{{ route($routeName) }}" @class(['mx-nav-link', 'is-active' => $active])>{{ $label }}@if ($badge > 0) <span class="mx-nav-badge" aria-label="{{ $badge }} unread">{{ $badge > 99 ? '99+' : $badge }}</span>@endif</a>
            @endif
        @endforeach
    </nav>
    <div class="mx-sidebar-foot">
        <div class="mx-user">{{ auth()->user()?->name }}</div>
        <form method="post" action="{{ route('mavira.logout') }}">
            @csrf
            <button type="submit" class="mx-link-btn">Sign out</button>
        </form>
        <div class="mx-site">{{ preg_replace('#^https?://#', '', config('mavira.website')) }}</div>
    </div>
</aside>
<label for="mx-nav-toggle" class="mx-nav-scrim" aria-hidden="true"></label>

<main class="mx-main">
    <div class="mx-topbar">
        <label for="mx-nav-toggle" class="mx-burger" aria-label="Menu">☰</label>
        @if ($bellOn)
            @include('mavira.layouts.partials.bell', ['unread' => $bellUnread, 'items' => $bellItems])
        @endif
    </div>
    <div class="mx-page-head">
        <div>
            <h1>@hasSection('heading') @yield('heading') @else @yield('title', 'Dashboard') @endif</h1>
            @hasSection('subheading')<p class="mx-muted">@yield('subheading')</p>@endif
        </div>
        <div class="mx-head-actions">@yield('header_actions')</div>
    </div>

    @include('mavira.layouts.partials.flash')

    @yield('content')
</main>
@endif
@stack('scripts')
@include('mavira.layouts.partials.confirm')
</body>
</html>
