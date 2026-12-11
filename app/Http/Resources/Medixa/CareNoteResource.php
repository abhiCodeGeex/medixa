<?php

namespace App\Http\Resources\Medixa;

use App\Http\Controllers\Api\V1\CareNoteController;
use App\Models\Medixa\CareNote;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CareNote */
class CareNoteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->participant_id,
            'participant_id' => $this->participant_id,
            'category' => $this->category,
            'category_label' => CareNoteController::categories()[$this->category] ?? $this->category,
            'body' => $this->body,
            'author' => $this->author ? ['id' => $this->author->id, 'name' => $this->author->name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
