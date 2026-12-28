<?php

namespace App\Filament\Resources\Mavira\Patients\Pages;

use App\Filament\Resources\Mavira\Patients\PatientIdActions;
use App\Filament\Resources\Mavira\Patients\PatientResource;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPatient extends ViewRecord
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PatientIdActions::deactivate(),
            PatientIdActions::reactivate(),
            RestoreAction::make(),
            EditAction::make(),
        ];
    }
}
