<?php

namespace App\Http\Middleware\Medixa;

use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Before a logged-in user can use the care app (/care):
 * 1. their email must be confirmed;
 * 2. if they hold level >= medixa.two_factor_required_from_level on any participant,
 *    two-factor must be on (they are sent to set it up).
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

        if ($user->email_verified_at === null) {
            return redirect()->route('medixa.verification.notice');
        }

        if ($this->mustSetUpTwoFactor($user)) {
            return redirect()->route('medixa.settings.two-factor')
                ->with('status', 'Your access level includes health information, so two-factor authentication is required. Please turn it on to continue.');
        }

        return $next($request);
    }

    public static function requiresTwoFactor(User $user): bool
    {
        $from = (int) config('medixa.two_factor_required_from_level', 0);
        if ($from < 1) {
            return false;
        }

        // Level held directly on a participant, or through an organisation (team) membership.
        return ParticipantAccess::query()->where('user_id', $user->id)->where('level', '>=', $from)->exists()
            || OrganisationMember::query()->where('user_id', $user->id)->where('level', '>=', $from)->exists();
    }

    private function mustSetUpTwoFactor(User $user): bool
    {
        return self::requiresTwoFactor($user) && ! app(TwoFactor::class)->isEnabled($user);
    }
}
