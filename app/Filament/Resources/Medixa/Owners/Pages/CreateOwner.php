<?php

namespace App\Filament\Resources\Medixa\Owners\Pages;

use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Models\User;
use App\Services\Medixa\CareAccounts;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** New owner: CareAccounts creates the account and emails the set-password link. */
class CreateOwner extends CreateRecord
{
    protected static string $resource = OwnerResource::class;

    protected static bool $canCreateAnother = false;

    protected ?string $createdMessage = null;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            /** @var User $owner */
            [$owner, $this->createdMessage] = app(CareAccounts::class)->createOwner(
                (string) $data['name'],
                (string) $data['email'],
                auth()->user(),
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['data.email' => $e->getMessage()]);
        }

        $owner->forceFill([
            'business_name' => filled($data['business_name'] ?? null) ? trim((string) $data['business_name']) : null,
            'abn' => filled($data['abn'] ?? null) ? trim((string) $data['abn']) : null,
            'phone' => filled($data['phone'] ?? null) ? trim((string) $data['phone']) : null,
        ])->save();

        return $owner;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->createdMessage ?? 'Owner created.';
    }

    protected function getRedirectUrl(): string
    {
        return OwnerResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
