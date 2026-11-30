<?php

namespace App\Filament\Resources\Medixa\Participants\Pages;

use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Filament\Widgets\Medixa\MedixaStatsOverview;
use Filament\Resources\Pages\ListRecords;

class ListParticipants extends ListRecords
{
    protected static string $resource = ParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            MedixaStatsOverview::class,
        ];
    }
}
