<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Which alerts a user wants for a patient, and how (email / push). */
class AlertSubscription extends Model
{
    protected $table = 'medixa_alert_subscriptions';

    protected $fillable = ['patient_id', 'user_id', 'on_scan', 'on_emergency', 'on_incident_note', 'via_email', 'via_push'];

    protected function casts(): array
    {
        return [
            'on_scan' => 'boolean', 'on_emergency' => 'boolean', 'on_incident_note' => 'boolean',
            'via_email' => 'boolean', 'via_push' => 'boolean',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
