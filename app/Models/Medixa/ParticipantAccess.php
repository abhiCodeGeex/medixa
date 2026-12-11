<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A patient assigned to one of its owner's users (medixa_participant_user). The role and "Edit
 * Profile" are on the user (same for all their patients); the former `level` column is unused.
 */
class ParticipantAccess extends Model
{
    protected $table = 'medixa_participant_user';

    protected $fillable = ['participant_id', 'user_id', 'granted_by'];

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
}
