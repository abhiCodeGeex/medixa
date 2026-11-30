<?php

namespace App\Filament\Resources\Medixa\Organisations\RelationManagers;

use App\Filament\Resources\Medixa\Participants\ParticipantResource;
use App\Models\Medixa\Participant;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Read-only list of the organisation's participants, linking to the participant admin page. */
class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participants';

    protected static ?string $title = 'Participants';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return true;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('last_name')
            ->defaultSort('last_name')
            ->recordUrl(fn (Participant $record): string => ParticipantResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('full_name')->label('Name')->searchable(['first_name', 'last_name']),
                TextColumn::make('status')->badge()->formatStateUsing(fn (?string $state): string => (string) config('medixa.statuses.'.$state, $state)),
                IconColumn::make('id_active')->label('ID active')->boolean(),
                TextColumn::make('created_at')->label('Created')->dateTime('d/m/Y'),
            ]);
    }
}
