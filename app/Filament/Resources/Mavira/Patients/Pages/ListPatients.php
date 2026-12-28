<?php

namespace App\Filament\Resources\Mavira\Patients\Pages;

use App\Filament\Resources\Mavira\Patients\PatientResource;
use Filament\Resources\Pages\ListRecords;

class ListPatients extends ListRecords
{
    protected static string $resource = PatientResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
