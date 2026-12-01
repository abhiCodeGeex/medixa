<?php

namespace App\Filament\Resources\Medixa\Concerns;

use App\Models\Medixa\Invitation;
use App\Services\Medixa\AccessLogger;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\On;

/**
 * Invitations sent (from the admin panel or the care app) that nobody has accepted yet,
 * with a Cancel action. Shared by the participant and organisation admin pages.
 */
trait ListsPendingInvitations
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    /** "Invite by email" on the same page fires this, so a new invitation shows without a reload. */
    #[On('medixa-invitations-changed')]
    public function refreshInvitations(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $this->scopeInvitations($query->whereNull('accepted_at')->with('inviter')))
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No invitations waiting')
            ->emptyStateDescription('Invitations sent with "Invite by email" show here until they are accepted.')
            ->columns([
                TextColumn::make('email')->searchable(),
                TextColumn::make('level')
                    ->badge()
                    ->formatStateUsing(fn (int $state): string => $state.' - '.config('medixa.levels.'.$state, 'Level '.$state)),
                TextColumn::make('inviter.name')->label('Invited by')->placeholder('-'),
                TextColumn::make('created_at')->label('Sent')->dateTime('d/m/Y'),
                TextColumn::make('expires_at')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn ($state, Invitation $record): string => $record->isPending()
                        ? 'Expires '.$record->expires_at?->format('d/m/Y')
                        : 'Expired')
                    ->color(fn (Invitation $record): string => $record->isPending() ? 'warning' : 'gray'),
            ])
            ->recordActions([
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Invitation $record): string => 'Cancel the invitation to '.$record->email.'?')
                    ->modalDescription('The link in their email stops working. You can invite them again later.')
                    ->action(function (Invitation $record): void {
                        $record->delete();
                        app(AccessLogger::class)->log($record->participant_id ? $record->participant : null, 'invite_cancelled', null, 'admin',
                            $record->email.' (level '.$record->level.') cancelled by admin');
                        Notification::make()->title('Invitation to '.$record->email.' cancelled.')->success()->send();
                    }),
            ]);
    }

    /** Narrow the relationship further where needed (organisation: team invitations only). */
    protected function scopeInvitations(Builder $query): Builder
    {
        return $query;
    }
}
