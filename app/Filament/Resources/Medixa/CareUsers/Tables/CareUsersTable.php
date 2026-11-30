<?php

namespace App\Filament\Resources\Medixa\CareUsers\Tables;

use App\Filament\Resources\Medixa\CareUsers\CareUserResource;
use App\Models\User;
use App\Notifications\Medixa\ResetPasswordNotification;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Password;

class CareUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                IconColumn::make('email_verified')
                    ->label('Email verified')
                    ->state(fn (User $record): bool => $record->email_verified_at !== null)
                    ->boolean(),
                // Reads the raw column so the secret is never decrypted or rendered.
                IconColumn::make('two_factor')
                    ->label('2FA')
                    ->state(fn (User $record): bool => filled($record->getRawOriginal('app_authentication_secret')))
                    ->boolean(),
                TextColumn::make('participants_count')
                    ->label('Participants')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('email_verified_at')
                    ->label('Email verified')
                    ->nullable(),
                TernaryFilter::make('two_factor')
                    ->label('2FA on')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('app_authentication_secret')->where('app_authentication_secret', '!=', ''),
                        false: fn (Builder $query): Builder => $query->where(fn (Builder $q) => $q->whereNull('app_authentication_secret')->orWhere('app_authentication_secret', '')),
                    ),
            ])
            ->recordActions([
                ActionGroup::make([
                    static::resetTwoFactorAction(),
                    static::markEmailVerifiedAction(),
                    static::sendPasswordResetAction(),
                ]),
            ]);
    }

    public static function resetTwoFactorAction(): Action
    {
        return Action::make('resetTwoFactor')
            ->label('Reset 2FA')
            ->icon('heroicon-o-shield-exclamation')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Turns off two-factor authentication and deletes the recovery codes. The user can sign in with their password and set 2FA up again.')
            ->visible(fn (User $record): bool => CareUserResource::canViewAny()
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

    public static function markEmailVerifiedAction(): Action
    {
        return Action::make('markEmailVerified')
            ->label('Mark email verified')
            ->icon('heroicon-o-check-badge')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => CareUserResource::canViewAny() && $record->email_verified_at === null)
            ->action(function (User $record): void {
                $record->forceFill(['email_verified_at' => now()])->save();

                Notification::make()->title('Email marked as verified.')->success()->send();
            });
    }

    public static function sendPasswordResetAction(): Action
    {
        return Action::make('sendPasswordReset')
            ->label('Send password reset link')
            ->icon('heroicon-o-envelope')
            ->requiresConfirmation()
            ->modalDescription(fn (User $record): string => 'Emails a password reset link to '.$record->email.'.')
            ->visible(fn (): bool => CareUserResource::canViewAny())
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

                Notification::make()
                    ->title('Reset link not sent.')
                    ->body(__($status))
                    ->warning()
                    ->send();
            });
    }
}
