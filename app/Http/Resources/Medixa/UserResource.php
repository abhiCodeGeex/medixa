<?php

namespace App\Http\Resources\Medixa;

use App\Models\User;
use App\Services\Medixa\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The signed-in person. account: "owner" | "user" (null for an account without care access);
 * role / can_edit for users: their role and Edit Profile (the same on all their patients);
 * owners: role null, can_edit true.
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $this->resource;
        $role = $user->isCareUser() ? $user->care_role : null;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->email_verified_at !== null,
            'two_factor_enabled' => app(TwoFactor::class)->isEnabled($user),
            'account' => $user->isCareOwner() ? User::CARE_OWNER : ($user->isCareUser() ? User::CARE_USER : null),
            'role' => $role,
            'role_label' => $user->isCareOwner() ? 'Owner' : ($role ? (string) config('medixa.roles.'.$role, ucfirst($role)) : null),
            'can_edit' => $user->isCareOwner() || ($user->isCareUser() && (bool) $user->can_edit),
        ];
    }
}
