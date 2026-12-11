<?php

namespace App\Filament\Resources\Medixa\Organisations\Pages;

use App\Filament\Resources\Medixa\Organisations\OrganisationResource;
use App\Models\Medixa\Organisation;
use App\Services\Medixa\Roles;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditOrganisation extends EditRecord
{
    protected static string $resource = OrganisationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    /** The owner is always a Manager member: add or promote the (new) owner. */
    protected function afterSave(): void
    {
        /** @var Organisation $organisation */
        $organisation = $this->getRecord();
        $member = $organisation->members()->firstOrNew(['user_id' => $organisation->owner_user_id]);
        if (! $member->exists || $member->role !== Roles::MANAGER) {
            $member->role = Roles::MANAGER;
            $member->can_edit = true;
            $member->added_by ??= auth()->id();
            $member->save();
        }
    }
}
