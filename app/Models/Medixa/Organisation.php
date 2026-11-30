<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A provider account ("main site profile"). Members hold a level (1-4) that applies to every
 * participant of the organisation. The owner is always a level-4 member.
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

    /** The organisation a user works in: one they own first, else the one where they hold the highest level. */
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
            ->orderByDesc('level')->orderBy('organisation_id')
            ->first();

        return $membership?->organisation;
    }

    /** Creates an organisation with the user as owner and level-4 member. */
    public static function createFor(User $user, string $name): self
    {
        $organisation = self::query()->create(['name' => $name, 'owner_user_id' => $user->id]);
        $organisation->members()->create([
            'user_id' => $user->id,
            'level' => (int) config('medixa.manage_level', 4),
            'added_by' => $user->id,
        ]);

        return $organisation;
    }

    public function levelOf(User $user): ?int
    {
        $level = $this->members()->where('user_id', $user->id)->value('level');

        return $level === null ? null : (int) $level;
    }

    public function isManagedBy(?User $user): bool
    {
        return $user !== null
            && ((int) $this->owner_user_id === (int) $user->id
                || ($this->levelOf($user) ?? 0) >= (int) config('medixa.manage_level', 4));
    }
}
