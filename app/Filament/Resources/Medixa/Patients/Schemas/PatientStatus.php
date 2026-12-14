<?php

namespace App\Filament\Resources\Medixa\Patients\Schemas;

class PatientStatus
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
