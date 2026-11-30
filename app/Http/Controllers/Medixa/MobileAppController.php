<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * /care/app - the installable mobile web app (PWA). The page is only a shell: the app signs in
 * through the API (/api/v1/auth/token), keeps the token in localStorage and talks JSON.
 */
class MobileAppController extends Controller
{
    public function show(): View
    {
        return view('medixa.app.show', [
            'apiBase' => url('/api/v1'),
            'vapidKey' => (string) config('medixa.push.public_key', ''),
        ]);
    }
}
