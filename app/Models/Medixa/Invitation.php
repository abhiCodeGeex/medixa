<?php

namespace App\Models\Medixa;

use App\Models\User;
use App\Services\Medixa\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invitation extends Model
{
    protected $table = 'medixa_invitations';

    // Either participant_id (access to one participant) or organisation_id (join a team) is set.
    protected $fillable = ['participant_id', 'organisation_id', 'email', 'role', 'can_edit', 'token', 'invited_by', 'accepted_at', 'expires_at'];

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
            $invitation->expires_at ??= now()->addDays(14);
        });
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_id');
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public function isTeamInvite(): bool
    {
        return $this->organisation_id !== null && $this->participant_id === null;
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /** "Carer" or "Doctor · Edit Profile". */
    public function describe(): string
    {
        return Roles::describe($this->role, (bool) $this->can_edit);
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
