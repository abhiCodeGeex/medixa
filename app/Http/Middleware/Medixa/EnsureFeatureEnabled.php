<?php

namespace App\Http\Middleware\Medixa;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 404 while a care-app feature is switched off: ->middleware(EnsureFeatureEnabled::class.':orders')
 * reads config('medixa.features.orders'). Checked per request, so tests can switch it on with config().
 */
class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(self::on($feature), 404);

        return $next($request);
    }

    public static function on(string $feature): bool
    {
        return (bool) config('medixa.features.'.$feature, false);
    }
}
