<?php

namespace App\Filament\Resources\Medixa\Participants\Schemas;

use App\Models\Medixa\Participant;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Account and ID facts only: no section data, no care notes. */
class ParticipantInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Participant')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('full_name')->label('Name'),
                        TextEntry::make('date_of_birth')->label('Date of birth')->date('d/m/Y')->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => (string) config('medixa.statuses.'.$state, $state))
                            ->color(fn (?string $state): string => ParticipantStatus::color($state)),
                        TextEntry::make('owner_label')
                            ->label('Owner')
                            ->state(fn (Participant $record): string => $record->owner
                                ? $record->owner->name.' ('.$record->owner->email.')'
                                : '-'),
                        TextEntry::make('created_at')->label('Created')->dateTime('d/m/Y H:i'),
                        TextEntry::make('deleted_at')->label('Archived')->dateTime('d/m/Y H:i')
                            ->visible(fn (Participant $record): bool => $record->trashed()),
                    ]),
                Section::make('ID')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('id_type')
                            ->label('ID type')
                            ->formatStateUsing(fn (?string $state): string => (string) config('medixa.id_types.'.$state, $state)),
                        IconEntry::make('id_active')->label('ID active')->boolean(),
                        TextEntry::make('last_accessed_at')->label('Last accessed')->dateTime('d/m/Y H:i')->placeholder('Never'),
                    ]),
            ]);
    }
}
