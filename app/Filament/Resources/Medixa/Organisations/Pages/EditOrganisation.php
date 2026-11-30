<?php

namespace App\Filament\Resources\Medixa\Organisations\Pages;

use App\Filament\Resources\Medixa\Organisations\OrganisationResource;
use App\Models\Medixa\Organisation;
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

    /** The owner is always a level-4 member: add or promote the (new) owner. */
    protected function afterSave(): void
    {
        /** @var Organisation $organisation */
        $organisation = $this->getRecord();
        $manageLevel = (int) config('medixa.manage_level', 4);

        $member = $organisation->members()->firstOrNew(['user_id' => $organisation->owner_user_id]);
        if (! $member->exists || $member->level < $manageLevel) {
            $member->level = $manageLevel;
            $member->added_by ??= auth()->id();
            $member->save();
        }
    }
}
