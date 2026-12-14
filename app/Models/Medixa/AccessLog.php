<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Audit trail: who scanned / viewed / changed what. Write through AccessLogger. */
class AccessLog extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'medixa_access_logs';

    protected $fillable = ['patient_id', 'user_id', 'action', 'method', 'section_key', 'detail', 'ip', 'user_agent'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
