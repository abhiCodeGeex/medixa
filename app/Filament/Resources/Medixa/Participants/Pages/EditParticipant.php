<?php

namespace App\Filament\Resources\Medixa\Participants\Pages;

use App\Filament\Resources\Medixa\Participants\ParticipantIdActions;
use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Models\Medixa\Participant;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditParticipant extends EditRecord
{
    protected static string $resource = ParticipantResource::class;

    /** @var list<int> users picked in the form (saved after the patient, for its owner) */
    protected array $assignedUsers = [];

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

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Participant $participant */
        $participant = $this->record;
        $data['assigned_users'] = $participant->users()->pluck('users.id')->map(fn ($id): string => (string) $id)->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->assignedUsers = array_map('intval', (array) ($data['assigned_users'] ?? []));
        unset($data['assigned_users']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Participant $participant */
        $participant = $this->record;

        // Only users of the patient's (possibly new) owner are kept.
        $participant->syncUsers($this->assignedUsers, (int) $participant->owner_user_id);
        app(\App\Services\Medixa\SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($participant, 'participant_updated', null, 'admin', 'Updated by admin');
    }
}
