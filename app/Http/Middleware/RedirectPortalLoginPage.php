<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * /portal/login is never a page anyone is meant to see: sign-in happens in the popup on the
 * marketing home page. App\Filament\Portal\Auth\Login::mount() redirected away, but only after
 * Livewire had started rendering the page inside a layout - and for some requests from inside
 * the portal (a signed-in browser on /portal/profiles, every 12-15 minutes, Nov 2026) that
 * layout resolved to a view named "app" that does not exist: a 500 instead of a redirect.
 *
 * Redirecting here, before Livewire is involved at all, gives every GET the same answer the
 * page meant to give - home for guests, the portal (or where they were going) for people who
 * are signed in - whatever headers or session state the request carries.
 */
class RedirectPortalLoginPage
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || ! $request->routeIs('filament.portal.auth.login')) {
            return $next($request);
        }

        if (Filament::auth()->check()) {
            return redirect()->intended(Filament::getPanel('portal')->getUrl());
        }

        return redirect()->route('marketing.home');
    }
}
