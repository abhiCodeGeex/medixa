<?php

namespace App\Filament\Resources\Medixa\Participants\Pages;

use App\Filament\Resources\Medixa\Participants\ParticipantIdActions;
use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Models\Medixa\Participant;
use App\Models\Medixa\ParticipantAccess;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\Roles;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditParticipant extends EditRecord
{
    protected static string $resource = ParticipantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ParticipantIdActions::deactivate(),
            ParticipantIdActions::reactivate(),
            DeleteAction::make()->label('Archive'),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var Participant $participant */
        $participant = $this->record;
        // The owner always manages the participant, as in the care app's create flow.
        $grant = ParticipantAccess::query()->firstOrNew([
            'participant_id' => $participant->id,
            'user_id' => $participant->owner_user_id,
        ]);

        if (! $grant->exists || $grant->role !== Roles::MANAGER) {
            $grant->role = Roles::MANAGER;
            $grant->can_edit = true;
            $grant->granted_by ??= auth()->id();
            $grant->save();
        }

        app(AccessLogger::class)->log($participant, 'participant_updated', null, 'admin', 'Updated by admin');
    }
}
