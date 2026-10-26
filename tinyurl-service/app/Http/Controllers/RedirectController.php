<?php

namespace App\Http\Controllers;

use App\Services\HitRecorder;
use App\Services\ShortUrlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

use function Illuminate\Support\defer;

class RedirectController extends Controller
{
    public function __invoke(Request $request, string $code, ShortUrlService $service, HitRecorder $hits): RedirectResponse
    {
        $link = $service->resolve($code);

        abort_unless($link, 404);

        // Recorded after the redirect has been sent, so counting never slows the visitor down
        // and a counting failure can never break the link.
        $visit = [
            'user_agent' => (string) $request->userAgent(),
            'referrer' => (string) $request->headers->get('referer', ''),
            'ip' => $request->ip(),
        ];
        defer(function () use ($hits, $link, $visit): void {
            try {
                $hits->record($link, $visit);
            } catch (\Throwable $e) {
                Log::warning('Could not record a short link hit', ['code' => $link->code, 'error' => $e->getMessage()]);
            }
        });

        // 302, not 301, so a link that is later changed or disabled is looked up again.
        return redirect()->away($link->long_url, 302)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
