<?php

namespace App\Filament\Resources\Medixa\Owners\Pages;

use App\Filament\Resources\Medixa\Owners\OwnerActions;
use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\CareAccounts;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditOwner extends EditRecord
{
    protected static string $resource = OwnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ActionGroup::make(OwnerActions::all()),
        ];
    }

    /** Only the owner's details; the account type, password and 2FA are not touched here. */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $record->forceFill([
            'name' => trim((string) $data['name']),
            'email' => CareAccounts::normaliseEmail((string) $data['email']),
            'business_name' => filled($data['business_name'] ?? null) ? trim((string) $data['business_name']) : null,
            'abn' => filled($data['abn'] ?? null) ? trim((string) $data['abn']) : null,
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
        ])->save();

        app(AccessLogger::class)->log(null, 'owner_changed', null, 'admin', "Owner #{$record->id} ({$record->email}) updated by admin");

        return $record;
    }
}
