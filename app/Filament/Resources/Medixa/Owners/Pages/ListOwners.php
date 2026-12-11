<?php

namespace App\Filament\Resources\Medixa\Owners\Pages;

use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Filament\Widgets\Medixa\MedixaStatsOverview;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOwners extends ListRecords
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New owner'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MedixaStatsOverview::class,
        ];
    }
}
