<?php

namespace App\Filament\Resources\Medixa\Owners;

use App\Models\User;
use App\Notifications\Medixa\ResetPasswordNotification;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\CareAccounts;
use App\Services\Medixa\SectionPermissions;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Password;

/** Account actions on an owner (list rows and the owner page): disable / enable, resend invite, 2FA, password. */
class OwnerActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [
            static::resendInvite(),
            static::disable(),
            static::enable(),
            static::resetTwoFactor(),
            static::sendPasswordReset(),
        ];
    }

    public static function disable(): Action
    {
        return Action::make('disableOwner')
            ->label('Disable')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The owner can no longer manage their patients, and is signed out of the mobile app. Their patients, users and data stay; you can enable the owner again.')
            ->visible(fn (User $record): bool => OwnerResource::canEdit($record) && $record->care_disabled_at === null)
            ->action(function (User $record): void {
                $record->forceFill(['care_disabled_at' => now()])->save();
                $record->tokens()->delete();
                app(SectionPermissions::class)->forget();
                app(AccessLogger::class)->log(null, 'owner_disabled', null, 'admin', "Owner {$record->email} disabled by admin");

                Notification::make()->title('Owner disabled.')->success()->send();
            });
    }

    public static function enable(): Action
    {
        return Action::make('enableOwner')
            ->label('Enable')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => OwnerResource::canEdit($record) && $record->care_disabled_at !== null)
            ->action(function (User $record): void {
                $record->forceFill(['care_disabled_at' => null])->save();
                app(SectionPermissions::class)->forget();
                app(AccessLogger::class)->log(null, 'owner_enabled', null, 'admin', "Owner {$record->email} enabled by admin");

                Notification::make()->title('Owner enabled.')->success()->send();
            });
    }

    public static function resendInvite(): Action
    {
        return Action::make('resendInvite')
            ->label('Resend invite')
            ->icon('heroicon-o-envelope')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'Emails '.$record->email.' a new link to set their password. The old link stops working.')
            ->visible(fn (User $record): bool => OwnerResource::canEdit($record) && AccountStatus::of($record) === AccountStatus::INVITED)
            ->action(function (User $record): void {
                app(CareAccounts::class)->resend($record, auth()->user());

                Notification::make()->title('Invitation sent again to '.$record->email.'.')->success()->send();
            });
    }

    public static function resetTwoFactor(): Action
    {
        return Action::make('resetTwoFactor')
            ->label('Reset 2FA')
            ->icon('heroicon-o-shield-exclamation')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Turns off two-factor authentication and deletes the recovery codes. They can sign in with their password and set 2FA up again.')
            ->visible(fn (User $record): bool => OwnerResource::canEdit($record)
                && (filled($record->getRawOriginal('app_authentication_secret')) || filled($record->getRawOriginal('app_authentication_recovery_codes'))))
            ->action(function (User $record): void {
                $record->forceFill([
                    'app_authentication_secret' => null,
                    'app_authentication_recovery_codes' => null,
                ])->save();

                app(AccessLogger::class)->log(null, 'two_factor_reset', null, 'admin', 'Admin reset 2FA for user #'.$record->id);

                Notification::make()->title('Two-factor authentication reset.')->success()->send();
            });
    }

    public static function sendPasswordReset(): Action
    {
        return Action::make('sendPasswordReset')
            ->label('Send password reset link')
            ->icon('heroicon-o-key')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'Emails a password reset link to '.$record->email.'.')
            ->visible(fn (User $record): bool => OwnerResource::canEdit($record) && AccountStatus::of($record) === AccountStatus::ACTIVE)
            ->action(function (User $record): void {
                $status = Password::broker('users')->sendResetLink(
                    ['email' => $record->email],
                    function ($user, string $token): void {
                        $user->notify(new ResetPasswordNotification($token));
                    },
                );

                if ($status === Password::RESET_LINK_SENT) {
                    Notification::make()->title('Password reset link sent.')->success()->send();

                    return;
                }

                Notification::make()->title('Reset link not sent.')->body(__($status))->warning()->send();
            });
    }
}
