<?php

namespace App\Http\Resources\Medixa;

use App\Models\Medixa\Participant;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Participant summary for the API list. photo_url is the token-authenticated API photo
 * endpoint (send the Bearer token with it); null when no photo is uploaded.
 *
 * @mixin Participant
 */
class ParticipantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $level = app(SectionPermissions::class)->levelFor($request->user(), $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->full_name,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'initials' => $this->initials(),
            'status' => $this->status,
            'status_label' => config('medixa.statuses.'.$this->status, $this->status),
            'id_type' => $this->id_type,
            'id_type_label' => $this->id_type ? config('medixa.id_types.'.$this->id_type, $this->id_type) : null,
            'id_active' => (bool) $this->id_active,
            'level' => $level,
            'level_label' => $level ? config('medixa.levels.'.$level) : null,
            'last_accessed_at' => $this->last_accessed_at?->toIso8601String(),
            'photo_url' => filled($this->photo_path)
                ? route('api.v1.participants.photo', ['participant' => $this->id, 'v' => substr(md5((string) $this->photo_path), 0, 8)])
                : null,
        ];
    }
}
