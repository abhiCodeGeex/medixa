<?php

namespace App\Filament\Resources\Medixa\Owners\Pages;

use App\Filament\Resources\Medixa\Owners\OwnerActions;
use App\Filament\Resources\Medixa\Owners\OwnerResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOwner extends ViewRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ActionGroup::make(OwnerActions::all()),
        ];
    }
}
