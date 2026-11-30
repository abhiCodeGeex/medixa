<?php

namespace App\Filament\Resources\Medixa\Participants\Pages;

use App\Filament\Resources\Medixa\Participants\ParticipantIdActions;
use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewParticipant extends ViewRecord
{
    protected static string $resource = ParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ParticipantIdActions::deactivate(),
            ParticipantIdActions::reactivate(),
            RestoreAction::make(),
            EditAction::make(),
        ];
    }
}
