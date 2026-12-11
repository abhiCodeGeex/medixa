<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Middleware\EnsureApiAccountReady;
use App\Http\Controllers\Controller;
use App\Http\Resources\Medixa\UserResource;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\Roles;
use App\Services\Medixa\SectionPermissions;
use App\Services\Medixa\TwoFactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/** Token login / logout and the signed-in user for the mobile + watch apps. */
class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function token(Request $request, TwoFactor $twoFactor): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:50'],
        ]);

        $key = 'medixa-api-login:'.Str::lower($data['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            return response()->json([
                'error' => 'too_many_attempts',
                'message' => 'Too many login attempts. Try again in '.$seconds.' seconds.',
                'retry_after' => $seconds,
            ], 429)->header('Retry-After', (string) $seconds);
        }

        /** @var User|null $user */
        $user = User::query()->where('email', $data['email'])->first();

        if (! $user || ! is_string($user->password) || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            return response()->json(['error' => 'invalid_credentials', 'message' => 'These credentials do not match our records.'], 422);
        }

        if ($problem = EnsureApiAccountReady::problem($user)) {
            RateLimiter::clear($key);

            return $problem;
        }

        if ($twoFactor->isEnabled($user)) {
            $code = trim((string) ($data['code'] ?? ''));
            $recovery = trim((string) ($data['recovery_code'] ?? ''));

            $passed = ($code !== '' && $twoFactor->verify((string) $user->app_authentication_secret, $code))
                || ($recovery !== '' && $twoFactor->useRecoveryCode($user, $recovery));

            if (! $passed) {
                if ($code !== '' || $recovery !== '') {
                    RateLimiter::hit($key, 60); // wrong codes count towards the lockout
                }

                return response()->json([
                    'error' => 'two_factor_required',
                    'message' => $code === '' && $recovery === ''
                        ? 'Enter the 6-digit code from your authenticator app.'
                        : 'That code is not valid. Try again.',
                ], 422);
            }
        }

        RateLimiter::clear($key);

        $token = $user->createToken(Str::limit(trim($data['device_name']), 100, ''));

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => (new UserResource($user))->resolve($request),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Signed out.']);
    }

    public function me(Request $request, SectionPermissions $perms): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $roles = Participant::query()->accessibleBy($user)->get()
            ->map(fn (Participant $p): ?string => $perms->roleFor($user, $p))
            ->filter();

        $byRole = [];
        foreach (Roles::options() as $role => $label) {
            $byRole[] = ['role' => $role, 'label' => $label, 'participants' => $roles->filter(fn ($r) => $r === $role)->count()];
        }
        $highest = $roles->reduce(fn (?string $carry, string $role): ?string => Roles::stronger($carry, $role));

        $organisations = OrganisationMember::query()->with('organisation')->where('user_id', $user->id)->get()
            ->filter(fn (OrganisationMember $m): bool => $m->organisation instanceof Organisation)
            ->map(fn (OrganisationMember $m): array => [
                'id' => $m->organisation->id,
                'name' => $m->organisation->name,
                'role' => $m->role,
                'role_label' => $m->roleLabel(),
                'can_edit' => $m->role === Roles::MANAGER || (bool) $m->can_edit,
                'is_owner' => (int) $m->organisation->owner_user_id === (int) $user->id,
            ])->values();

        return response()->json([
            'user' => (new UserResource($user))->resolve($request),
            'access' => [
                'participants' => $roles->count(),
                'highest_role' => $highest,
                'highest_role_label' => $highest ? Roles::label($highest) : null,
                'by_role' => $byRole,
            ],
            'organisations' => $organisations,
        ]);
    }
}
