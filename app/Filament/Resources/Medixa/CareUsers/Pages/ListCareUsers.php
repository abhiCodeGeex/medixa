<?php

namespace App\Filament\Resources\Medixa\CareUsers\Pages;

use App\Filament\Resources\Medixa\CareUsers\CareUserResource;
use Filament\Resources\Pages\ListRecords;

class ListCareUsers extends ListRecords
{
    protected static string $resource = CareUserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
