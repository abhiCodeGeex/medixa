<?php

namespace App\Filament\Resources\Medixa\Owners;

use App\Models\Medixa\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Status of an owner or user account in the admin: active, invited (set-password link not used yet) or disabled. */
class AccountStatus
{
    public const ACTIVE = 'active';

    public const INVITED = 'invited';

    public const DISABLED = 'disabled';

    public const LABELS = [
        self::ACTIVE => 'Active',
        self::INVITED => 'Invited',
        self::DISABLED => 'Disabled',
    ];

    public static function of(User $account): string
    {
        if ($account->care_disabled_at !== null) {
            return self::DISABLED;
        }

        // Lists select pending_invites (OwnerResource / UsersRelationManager), else ask the model.
        $pending = array_key_exists('pending_invites', $account->getAttributes())
            ? (int) $account->getAttribute('pending_invites') > 0
            : $account->hasPendingCareInvitation();

        return $pending ? self::INVITED : self::ACTIVE;
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? ucfirst($status);
    }

    public static function color(string $status): string
    {
        return match ($status) {
            self::ACTIVE => 'success',
            self::INVITED => 'warning',
            default => 'gray',
        };
    }

    public static function filter(Builder $query, ?string $status): Builder
    {
        $pending = fn ($q) => $q->from('medixa_invitations')
            ->whereColumn('medixa_invitations.user_id', 'users.id')
            ->whereNull('medixa_invitations.accepted_at');

        return match ($status) {
            self::DISABLED => $query->whereNotNull('users.care_disabled_at'),
            self::INVITED => $query->whereNull('users.care_disabled_at')->whereExists($pending),
            self::ACTIVE => $query->whereNull('users.care_disabled_at')->whereNotExists($pending),
            default => $query,
        };
    }

    public static function pendingInvitesSubquery(): \Illuminate\Database\Eloquent\Builder
    {
        return Invitation::query()->selectRaw('count(*)')
            ->whereColumn('medixa_invitations.user_id', 'users.id')
            ->whereNull('medixa_invitations.accepted_at');
    }
}
