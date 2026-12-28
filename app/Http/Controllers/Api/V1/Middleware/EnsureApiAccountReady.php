<?php

namespace App\Http\Controllers\Api\V1\Middleware;

use App\Http\Middleware\Mavira\EnsureCareAccountReady;
use App\Models\User;
use App\Services\Mavira\TwoFactor;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API twin of EnsureCareAccountReady: a token is only useful while the account has a confirmed
 * email and, for owners and users with "Edit Profile", two-factor turned on (set up on the website).
 * Checked on every request, so a token issued earlier stops working if the rules change.
 */
class EnsureApiAccountReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ($error = self::problem($user)) !== null) {
            return $error;
        }

        return $next($request);
    }

    /** 403 JSON response when the account may not use the API yet, null when it may. */
    public static function problem(User $user): ?JsonResponse
    {
        if (EnsureCareAccountReady::isDisabled($user)) {
            return response()->json([
                'error' => 'account_disabled',
                'message' => 'This account has been disabled. Contact Mavira Health support.',
            ], 403);
        }

        if ($user->email_verified_at === null) {
            return response()->json([
                'error' => 'email_unverified',
                'message' => 'Please confirm your email address first (see the email we sent you).',
            ], 403);
        }

        if (EnsureCareAccountReady::requiresTwoFactor($user) && ! app(TwoFactor::class)->isEnabled($user)) {
            return response()->json([
                'error' => 'two_factor_setup_required',
                'message' => 'Your account requires two-factor authentication. Turn it on in Mavira Health on the website (Settings > Two-factor), then sign in again.',
            ], 403);
        }

        return null;
    }
}
