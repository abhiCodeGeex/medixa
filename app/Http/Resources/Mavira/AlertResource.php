<?php

namespace App\Http\Resources\Mavira;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * A database notification (Mavira Health PatientAlert or any other) as an alert.
 *
 * @mixin DatabaseNotification
 */
class AlertResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = (array) $this->data;

        return [
            'id' => $this->id,
            'type' => $data['alert_type'] ?? class_basename((string) $this->type),
            'title' => $data['title'] ?? 'Alert',
            'body' => $data['body'] ?? null,
            'patient_id' => isset($data['patient_id']) ? (int) $data['patient_id'] : null,
            'url' => $data['url'] ?? null,
            'map_url' => $data['map_url'] ?? null,
            'read' => $this->read_at !== null,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
