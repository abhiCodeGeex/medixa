<?php

namespace App\Filament\Resources\Medixa\Patients\Pages;

use App\Filament\Resources\Medixa\Patients\PatientIdActions;
use App\Filament\Resources\Medixa\Patients\PatientResource;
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
