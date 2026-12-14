<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CareNote extends Model
{
    protected $table = 'medixa_care_notes';

    protected $fillable = ['patient_id', 'user_id', 'category', 'body'];

    protected function casts(): array
    {
        return ['body' => 'encrypted'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
