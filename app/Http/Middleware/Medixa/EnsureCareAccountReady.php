<?php

namespace App\Http\Middleware\Medixa;

use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\ParticipantAccess;
use App\Models\User;
use App\Services\Medixa\Roles;
use App\Services\Medixa\TwoFactor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Before a logged-in user can use the care app (/care):
 * 1. their email must be confirmed;
 * 2. if they hold a role or Edit Profile listed in medixa.two_factor_required_for on any
 *    participant (directly or in a team), two-factor must be on (they are sent to set it up).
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
                ->with('status', 'As a Manager or someone who can edit profiles you work with health information, so two-factor authentication is required. Please turn it on to continue.');
        }

        return $next($request);
    }

    public static function requiresTwoFactor(User $user): bool
    {
        $for = array_map('strtolower', (array) config('medixa.two_factor_required_for', []));
        $roles = array_values(array_intersect(Roles::ALL, $for));
        $edit = in_array('edit', $for, true);
        if ($roles === [] && ! $edit) {
            return false;
        }

        $matches = function ($query) use ($roles, $edit) {
            return $query->where(function ($q) use ($roles, $edit): void {
                if ($roles !== []) {
                    $q->whereIn('role', $roles);
                }
                if ($edit) {
                    $q->orWhere('can_edit', true);
                }
            });
        };

        // Role held directly on a participant, or through an organisation (team) membership.
        return $matches(ParticipantAccess::query()->where('user_id', $user->id))->exists()
            || $matches(OrganisationMember::query()->where('user_id', $user->id))->exists();
    }

    private function mustSetUpTwoFactor(User $user): bool
    {
        return self::requiresTwoFactor($user) && ! app(TwoFactor::class)->isEnabled($user);
    }
}
