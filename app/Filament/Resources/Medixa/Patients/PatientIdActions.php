<?php

namespace App\Filament\Resources\Medixa\Patients;

use App\Models\Medixa\Patient;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/** Deactivate / reactivate ID actions shared by the table and the record pages. */
class PatientIdActions
{
    public static function deactivate(): Action
    {
        return Action::make('deactivateId')
            ->label('Deactivate ID')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Scanning this patient\'s QR code or NFC tag will stop showing any information until the ID is reactivated.')
            ->visible(fn (Patient $record): bool => $record->id_active && ! $record->trashed() && PatientResource::canEdit($record))
            ->action(fn (Patient $record) => static::toggle($record, false));
    }

    public static function reactivate(): Action
    {
        return Action::make('reactivateId')
            ->label('Reactivate ID')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (Patient $record): bool => ! $record->id_active && ! $record->trashed() && PatientResource::canEdit($record))
            ->action(fn (Patient $record) => static::toggle($record, true));
    }

    protected static function toggle(Patient $record, bool $active): void
    {
        $record->forceFill(['id_active' => $active])->save();

        app(AccessLogger::class)->log($record, 'id_changed', null, 'admin', $active ? 'ID reactivated by admin' : 'ID deactivated by admin');

        Notification::make()
            ->title($active ? 'ID reactivated.' : 'ID deactivated.')
            ->success()
            ->send();
    }
}
