<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A user's level (1-4) on one participant. */
class ParticipantAccess extends Model
{
    protected $table = 'medixa_participant_user';

    protected $fillable = ['participant_id', 'user_id', 'level', 'granted_by'];

    protected function casts(): array
    {
        return ['level' => 'integer'];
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

    public function levelLabel(): string
    {
        return (string) config('medixa.levels.'.$this->level, 'Level '.$this->level);
    }
}
