<?php

namespace App\Filament\Resources\Medixa\Patients\Pages;

use App\Filament\Resources\Medixa\Patients\PatientIdActions;
use App\Filament\Resources\Medixa\Patients\PatientResource;
use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPatient extends EditRecord
{
    protected static string $resource = PatientResource::class;

    /** @var list<int> users picked in the form (saved after the patient, for its owner) */
    protected array $assignedUsers = [];

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            PatientIdActions::deactivate(),
            PatientIdActions::reactivate(),
            DeleteAction::make()->label('Archive'),
            RestoreAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Patient $patient */
        $patient = $this->record;
        $data['assigned_users'] = $patient->users()->pluck('users.id')->map(fn ($id): string => (string) $id)->all();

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
        /** @var Patient $patient */
        $patient = $this->record;

        // Only users of the patient's (possibly new) owner are kept.
        $patient->syncUsers($this->assignedUsers, (int) $patient->owner_user_id);
        app(\App\Services\Medixa\SectionPermissions::class)->forget();

        app(AccessLogger::class)->log($patient, 'patient_updated', null, 'admin', 'Updated by admin');
    }
}
