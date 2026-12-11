<?php

namespace App\Models\Medixa;

use App\Models\User;
use App\Services\Medixa\Roles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's role (Family / Carer / Doctor / Manager) and Edit Profile tick on one participant. */
class ParticipantAccess extends Model
{
    protected $table = 'medixa_participant_user';

    protected $fillable = ['participant_id', 'user_id', 'role', 'can_edit', 'granted_by'];

    protected function casts(): array
    {
        return ['can_edit' => 'boolean'];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function roleLabel(): string
    {
        return Roles::label($this->role);
    }

    /** "Doctor" or "Doctor · Edit Profile". */
    public function describe(): string
    {
        return Roles::describe($this->role, (bool) $this->can_edit);
    }
}
