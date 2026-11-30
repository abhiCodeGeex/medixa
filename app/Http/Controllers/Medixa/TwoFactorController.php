<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Medixa\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Two-factor authentication (authenticator app) for care users:
 * - login challenge: code or a one-time recovery code after a correct password;
 * - settings: turn on (scan QR, confirm a code, get recovery codes), turn off, new recovery codes.
 */
class TwoFactorController extends Controller
{
    public const PENDING_KEY = 'medixa.2fa.pending';

    private const SETUP_KEY = 'medixa.2fa.setup_secret';

    public function __construct(private readonly TwoFactor $twoFactor) {}

    // ---------------------------------------------------------------- login challenge

    public function challenge(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('medixa.login')->withErrors(['email' => 'Please log in again.']);
        }

        return view('medixa.auth.two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('medixa.login')->withErrors(['email' => 'Your login timed out. Please log in again.']);
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $key = 'medixa-2fa:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $code = (string) $request->input('code', '');
        $recovery = (string) $request->input('recovery_code', '');

        $ok = $recovery !== ''
            ? $this->twoFactor->useRecoveryCode($user, $recovery)
            : $this->twoFactor->verify((string) $user->app_authentication_secret, $code);

        if (! $ok) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                $recovery !== '' ? 'recovery_code' : 'code' => $recovery !== ''
                    ? 'That recovery code is not valid or has already been used.'
                    : 'That code is not valid. Check the time on your phone and try the newest code.',
            ]);
        }

        RateLimiter::clear($key);
        $pending = (array) $request->session()->pull(self::PENDING_KEY);

        Auth::login($user, (bool) ($pending['remember'] ?? false));
        $request->session()->regenerate();

        $redirect = redirect()->intended(route('medixa.dashboard'));

        if ($recovery !== '') {
            $left = $this->twoFactor->remainingRecoveryCodes($user);
            $redirect->with('status', "You used a recovery code. {$left} left - you can make new ones in Settings.");
        }

        return $redirect;
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING_KEY);

        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING_KEY);

            return null;
        }

        $user = User::query()->find($pending['user_id'] ?? null);

        return $user && $this->twoFactor->isEnabled($user) ? $user : null;
    }

    // ---------------------------------------------------------------- settings

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $enabled = $this->twoFactor->isEnabled($user);

        $secret = null;
        $qr = null;
        if (! $enabled) {
            $secret = $request->session()->get(self::SETUP_KEY) ?: $this->twoFactor->generateSecret();
            $request->session()->put(self::SETUP_KEY, $secret);
            $qr = $this->twoFactor->qrSvg($user, $secret);
        }

        return view('medixa.settings.two-factor', [
            'enabled' => $enabled,
            'secret' => $secret,
            'qr' => $qr,
            'remaining' => $enabled ? $this->twoFactor->remainingRecoveryCodes($user) : 0,
            'recoveryCodes' => $request->session()->get('medixa.2fa.recovery_codes'),
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);

        /** @var User $user */
        $user = $request->user();
        $secret = (string) $request->session()->get(self::SETUP_KEY, '');

        if ($secret === '' || ! $this->twoFactor->verify($secret, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'That code did not match. Scan the QR code again and enter the newest code.']);
        }

        $codes = $this->twoFactor->enable($user, $secret);
        $request->session()->forget(self::SETUP_KEY);

        return redirect()->route('medixa.settings.two-factor')
            ->with('status', 'Two-factor authentication is on.')
            ->with('medixa.2fa.recovery_codes', $codes);
    }

    public function disable(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $this->twoFactor->disable($request->user());

        return redirect()->route('medixa.settings.two-factor')->with('status', 'Two-factor authentication is off.');
    }

    public function regenerate(Request $request): RedirectResponse
    {
        $this->confirmPassword($request);
        $codes = $this->twoFactor->regenerateRecoveryCodes($request->user());

        return redirect()->route('medixa.settings.two-factor')
            ->with('status', 'New recovery codes made. The old ones no longer work.')
            ->with('medixa.2fa.recovery_codes', $codes);
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['current_password' => ['required', 'string']]);

        if (! Hash::check((string) $request->input('current_password'), (string) $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'Your current password is not correct.']);
        }
    }
}
