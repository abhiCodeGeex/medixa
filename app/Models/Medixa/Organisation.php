<?php

namespace App\Models\Medixa;

use App\Models\User;
use App\Services\Medixa\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A provider account ("main site profile"). Members hold a role (+ Edit Profile) that applies to
 * every participant of the organisation. The owner is always a Manager member.
 */
class Organisation extends Model
{
    protected $table = 'medixa_organisations';

    protected $fillable = ['name', 'owner_user_id', 'abn', 'phone'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(OrganisationMember::class, 'organisation_id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(Participant::class, 'organisation_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'organisation_id');
    }

    /** The organisation a user works in: one they own first, else the one where they hold the strongest role. */
    public static function currentFor(?User $user): ?self
    {
        if (! $user) {
            return null;
        }

        $owned = self::query()->where('owner_user_id', $user->id)->orderBy('id')->first();
        if ($owned) {
            return $owned;
        }

        $membership = OrganisationMember::query()
            ->where('user_id', $user->id)
            ->orderBy('organisation_id')
            ->get()
            ->sortByDesc(fn (OrganisationMember $m): int => Roles::rank($m->role))
            ->first();

        return $membership?->organisation;
    }

    /** Creates an organisation with the user as owner and Manager member. */
    public static function createFor(User $user, string $name): self
    {
        $organisation = self::query()->create(['name' => $name, 'owner_user_id' => $user->id]);
        $organisation->members()->create([
            'user_id' => $user->id,
            'role' => Roles::MANAGER,
            'can_edit' => true,
            'added_by' => $user->id,
        ]);

        return $organisation;
    }

    public function roleOf(User $user): ?string
    {
        $role = $this->members()->where('user_id', $user->id)->value('role');

        return $role === null ? null : (string) $role;
    }

    public function isManagedBy(?User $user): bool
    {
        return $user !== null
            && ((int) $this->owner_user_id === (int) $user->id || $this->roleOf($user) === Roles::MANAGER);
    }
}
