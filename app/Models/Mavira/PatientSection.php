<?php

namespace App\Models\Mavira;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientSection extends Model
{
    protected $table = 'mavira_patient_sections';

    protected $fillable = ['patient_id', 'section_key', 'data', 'visibility', 'updated_by'];

    protected function casts(): array
    {
        return [
            'data' => 'encrypted:array',
            // Ticks that differ from the template: {show, public, family, carer, doctor}; null = template.
            'visibility' => 'array',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** Section definition from config('mavira.sections'). */
    public function definition(): array
    {
        return (array) config('mavira.sections.'.$this->section_key, []);
    }
}
