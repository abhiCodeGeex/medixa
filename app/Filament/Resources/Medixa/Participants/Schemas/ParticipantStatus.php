<?php

namespace App\Filament\Resources\Medixa\Participants\Schemas;

class ParticipantStatus
{
    public static function color(?string $status): string
    {
        return match ($status) {
            'active' => 'success',
            'needs_attention' => 'warning',
            default => 'gray',
        };
    }
}
