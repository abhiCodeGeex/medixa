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

        // Accounts that never registered here (e.g. older ScanLink logins) have had no link yet:
        // send one the first time this page is shown in the session. New registrations already got one.
        if (! $request->session()->has(self::SENT_KEY)) {
            $request->user()->notify(new VerifyEmailNotification);
            $request->session()->put(self::SENT_KEY, now()->getTimestamp());
        }

        return view('medixa.auth.verify-email');
    }

    public const SENT_KEY = 'medixa.verification_sent';

    public function send(Request $request): RedirectResponse
    {
        if ($request->user()->email_verified_at === null) {
            $request->user()->notify(new VerifyEmailNotification);
            $request->session()->put(self::SENT_KEY, now()->getTimestamp());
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
