<?php

namespace App\Filament\Resources\Medixa\Participants\Tables;

use App\Filament\Resources\Medixa\Participants\ParticipantIdActions;
use App\Filament\Resources\Medixa\Participants\Schemas\ParticipantStatus;
use App\Models\Medixa\Participant;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ParticipantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('owner')->withCount('users'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->state(fn (Participant $record): string => $record->full_name)
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['last_name', 'first_name']),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->description(fn (Participant $record): ?string => $record->owner?->business_name ?: $record->owner?->email)
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.statuses.'.$state, $state))
                    ->color(fn (?string $state): string => ParticipantStatus::color($state))
                    ->sortable(),
                TextColumn::make('id_type')
                    ->label('ID type')
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.id_types.'.$state, $state)),
                IconColumn::make('id_active')
                    ->label('ID active')
                    ->boolean(),
                TextColumn::make('access_grants_count')
                    ->label('Users')
                    ->sortable(),
                TextColumn::make('last_accessed_at')
                    ->label('Last accessed')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Never')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('owner_user_id')
                    ->label('Owner')
                    ->relationship('owner', 'name', fn (Builder $query): Builder => $query->where('care_account', User::CARE_OWNER))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')->options(config('medixa.statuses')),
                SelectFilter::make('id_type')->label('ID type')->options(config('medixa.id_types')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make([
                    ParticipantIdActions::deactivate(),
                    ParticipantIdActions::reactivate(),
                    RestoreAction::make(),
                ]),
            ]);
    }
}
