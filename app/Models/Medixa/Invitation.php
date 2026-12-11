<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Email invitation to set a password for an account that was created for someone:
 *   kind "owner" - the admin created an owner account;
 *   kind "user"  - an owner created one of their users (role, Edit Profile and patients are
 *                  already on the user, so they can be assigned while the invite is pending).
 * Valid 14 days; the owner (or admin) can resend (new link) or cancel.
 * Former per-patient / team invitations (participant_id, organisation_id, level) are no longer made.
 */
class Invitation extends Model
{
    public const KIND_OWNER = 'owner';

    public const KIND_USER = 'user';

    public const VALID_DAYS = 14;

    protected $table = 'medixa_invitations';

    protected $fillable = ['kind', 'user_id', 'owner_id', 'email', 'role', 'can_edit', 'token', 'invited_by', 'accepted_at', 'expires_at'];

    protected function casts(): array
    {
        return [
            'can_edit' => 'boolean',
            'accepted_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation): void {
            $invitation->token ??= Str::random(48);
            $invitation->expires_at ??= now()->addDays(self::VALID_DAYS);
        });
    }

    /** The account the invitation sets a password for. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** For user invitations: the owner the user belongs to. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function isExpired(): bool
    {
        return $this->accepted_at === null && $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** New link and 14 more days (resend). */
    public function renew(): void
    {
        $this->forceFill(['token' => Str::random(48), 'expires_at' => now()->addDays(self::VALID_DAYS)])->save();
    }
}
