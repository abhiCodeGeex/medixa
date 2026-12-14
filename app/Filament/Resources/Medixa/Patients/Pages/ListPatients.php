<?php

namespace App\Filament\Resources\Medixa\Patients\Pages;

use App\Filament\Resources\Medixa\Patients\PatientResource;
use Filament\Resources\Pages\ListRecords;

class ListPatients extends ListRecords
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
