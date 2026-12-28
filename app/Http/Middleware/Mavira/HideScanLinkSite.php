<?php

namespace App\Http\Middleware\Mavira;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mavira Health is built on ScanLink. Unless config('mavira.scanlink_site') is on, the inherited ScanLink
 * client portal (/portal) and ScanLink marketing pages are switched off and send people to the
 * Mavira Health equivalents. The admin panel (/admin) and public ScanLink profile scans are untouched.
 */
class HideScanLinkSite
{
    /** ScanLink marketing route => Mavira Health route. Anything else under marketing.* goes home. */
    private const MARKETING_MAP = [
        'marketing.privacy' => 'mavira.site.privacy',
        'marketing.terms' => 'mavira.site.terms',
        'marketing.contact' => 'mavira.site.contact',
        'marketing.how-to' => 'mavira.site.how-it-works',
        'marketing.faq' => 'mavira.site.resources',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('mavira.scanlink_site')) {
            return $next($request);
        }

        $path = trim($request->path(), '/');

        if ($path === 'portal' || str_starts_with($path, 'portal/') || $path === 'portal-login' || $request->routeIs('filament.portal.*')) {
            // Livewire/asset calls from a stale portal tab get a plain 404 rather than an HTML redirect.
            return $request->expectsJson() || $request->hasHeader('X-Livewire')
                ? abort(404)
                : redirect('/care');
        }

        if ($request->routeIs('marketing.*') && ! $request->routeIs('marketing.home')) {
            foreach (self::MARKETING_MAP as $from => $to) {
                if ($request->routeIs($from)) {
                    return redirect()->route($to, status: 301);
                }
            }

            return redirect('/', 301);
        }

        return $next($request);
    }
}
