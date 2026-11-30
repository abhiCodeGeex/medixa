<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganisationMember extends Model
{
    protected $table = 'medixa_organisation_members';

    protected $fillable = ['organisation_id', 'user_id', 'level', 'added_by'];

    protected function casts(): array
    {
        return ['level' => 'integer'];
    }

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'organisation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function levelLabel(): string
    {
        return (string) config('medixa.levels.'.$this->level, 'Level '.$this->level);
    }
}
