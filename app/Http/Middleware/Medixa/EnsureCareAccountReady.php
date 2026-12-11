<?php

namespace App\Http\Middleware\Medixa;

use App\Models\User;
use App\Services\Medixa\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Before a logged-in user can use the care app (/care):
 * 0. their account (or their owner's) must not be disabled by the admin;
 * 1. their email must be confirmed;
 * 2. owners and users with "Edit Profile" (config medixa.two_factor_required_for) must have
 *    two-factor on (they are sent to set it up).
 * Guests pass through (the `auth` middleware or the public scan pages deal with them).
 */
class EnsureCareAccountReady
{
    /** Routes that must stay reachable while the account is not ready. */
    private const ALWAYS_ALLOWED = [
        'medixa.logout',
        'medixa.verification.*',
        'medixa.settings',
        'medixa.settings.*',
        'medixa.invitations.*',
        'medixa.scan.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $request->routeIs(...self::ALWAYS_ALLOWED)) {
            return $next($request);
        }

        if (self::isDisabled($user)) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('medixa.login')
                ->withErrors(['email' => 'This account has been disabled. Contact Medixa support.']);
        }

        if ($user->email_verified_at === null) {
            return redirect()->route('medixa.verification.notice');
        }

        if ($this->mustSetUpTwoFactor($user)) {
            return redirect()->route('medixa.settings.two-factor')
                ->with('status', 'Your account can change health information, so two-factor authentication is required. Please turn it on to continue.');
        }

        return $next($request);
    }

    /** Owners (owner), users with "Edit Profile" (edit) or every user (user), per config. */
    public static function requiresTwoFactor(User $user): bool
    {
        $for = (array) config('medixa.two_factor_required_for', []);

        return ($user->isCareOwner() && in_array('owner', $for, true))
            || ($user->isCareUser() && (in_array('user', $for, true) || ($user->can_edit && in_array('edit', $for, true))));
    }

    /** Disabled by the admin: the owner, or the owner a user belongs to. */
    public static function isDisabled(User $user): bool
    {
        if ($user->care_disabled_at !== null) {
            return true;
        }

        return $user->isCareUser() && $user->careOwner?->care_disabled_at !== null;
    }

    private function mustSetUpTwoFactor(User $user): bool
    {
        return self::requiresTwoFactor($user) && ! app(TwoFactor::class)->isEnabled($user);
    }
}
