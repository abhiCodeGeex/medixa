<?php

namespace App\Filament\Resources\Medixa\Owners\RelationManagers;

use App\Filament\Resources\Medixa\Owners\OwnerResource;
use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Filament\Resources\Medixa\Participants\Schemas\ParticipantStatus;
use App\Models\Medixa\Participant;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** The owner's patients (no health data), each linking to the patient in admin. */
class PatientsRelationManager extends RelationManager
{
    protected static string $relationship = 'ownedPatients';

    protected static ?string $title = 'Patients';

    protected static ?string $modelLabel = 'patient';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return OwnerResource::canViewAny();
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('users'))
            ->defaultSort('last_name')
            ->recordUrl(fn (Participant $record): string => ParticipantResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Name')
                    ->state(fn (Participant $record): string => $record->full_name)
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(['last_name', 'first_name']),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.statuses.'.$state, $state))
                    ->color(fn (?string $state): string => ParticipantStatus::color($state)),
                TextColumn::make('id_type')
                    ->label('ID type')
                    ->formatStateUsing(fn (?string $state): string => (string) config('medixa.id_types.'.$state, $state)),
                IconColumn::make('id_active')->label('ID active')->boolean(),
                TextColumn::make('users_count')->label('Users')->sortable(),
                TextColumn::make('last_accessed_at')->label('Last accessed')->dateTime('d/m/Y H:i')->placeholder('Never'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Participant $record): string => ParticipantResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
