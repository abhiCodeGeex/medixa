<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Notifications\Medixa\VerifyEmailNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Email confirmation for care accounts (custom, so ScanLink's own sign-ups are unaffected). */
class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->email_verified_at !== null) {
            return redirect()->route('medixa.dashboard');
        }

        return view('medixa.auth.verify-email');
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->email_verified_at === null) {
            $request->user()->notify(new VerifyEmailNotification);
        }

        return back()->with('status', 'We have sent a new confirmation link to '.$request->user()->email.'.');
    }

    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();

        // The signed link must belong to the logged-in account and its current email.
        abort_unless((string) $user->getKey() === $id && hash_equals(sha1((string) $user->email), $hash), 403);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->intended(route('medixa.dashboard'))->with('status', 'Thanks — your email is confirmed.');
    }
}
