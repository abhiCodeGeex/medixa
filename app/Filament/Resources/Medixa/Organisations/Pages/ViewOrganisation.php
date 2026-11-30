<?php

namespace App\Filament\Resources\Medixa\Organisations\Pages;

use App\Filament\Resources\Medixa\Organisations\OrganisationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrganisation extends ViewRecord
{
    protected static string $resource = OrganisationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
