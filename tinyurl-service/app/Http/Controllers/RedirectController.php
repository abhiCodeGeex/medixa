<?php

namespace App\Http\Controllers;

use App\Services\ShortUrlService;
use Illuminate\Http\RedirectResponse;

class RedirectController extends Controller
{
    public function __invoke(string $code, ShortUrlService $service): RedirectResponse
    {
        $link = $service->resolve($code);

        abort_unless($link, 404);

        // 302, not 301, so a link that is later changed or disabled is looked up again.
        return redirect()->away($link->long_url, 302)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }
}
