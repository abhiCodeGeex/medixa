<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParticipantSection extends Model
{
    protected $table = 'medixa_participant_sections';

    // visibility: only the ticks (show / public / family / carer / doctor) that differ from the
    // template; null = template defaults. See SectionPermissions.
    protected $fillable = ['participant_id', 'section_key', 'data', 'visibility', 'updated_by'];

    protected function casts(): array
    {
        return [
            'data' => 'encrypted:array',
            'visibility' => 'array',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(Participant::class, 'participant_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Section definition from config('medixa.sections'). */
    public function definition(): array
    {
        return (array) config('medixa.sections.'.$this->section_key, []);
    }
}
