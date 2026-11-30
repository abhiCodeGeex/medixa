<?php

namespace App\Filament\Resources\Medixa\Participants\Schemas;

use App\Enums\UserType;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Participant')
                    ->columns(2)
                    ->schema([
                        TextInput::make('first_name')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('last_name')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('date_of_birth')
                            ->label('Date of birth')
                            ->native(false)
                            ->displayFormat('d/m/Y')
                            ->maxDate(now()),
                        Select::make('status')
                            ->options(config('medixa.statuses'))
                            ->required(),
                        Select::make('owner_user_id')
                            ->label('Owner')
                            ->relationship(
                                'owner',
                                'name',
                                fn (Builder $query): Builder => $query->where('user_type', UserType::Portal->value),
                            )
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name.' ('.$record->email.')')
                            ->searchable(['name', 'email'])
                            ->preload()
                            ->required()
                            ->helperText('The owner is given level 4 (manager) access if they do not already have it.'),
                    ]),
                Section::make('ID')
                    ->columns(2)
                    ->schema([
                        Select::make('id_type')
                            ->label('ID type')
                            ->options(config('medixa.id_types'))
                            ->required(),
                        Toggle::make('id_active')
                            ->label('ID active')
                            ->helperText('When off, scanning the QR code / NFC tag shows nothing.'),
                    ]),
            ]);
    }
}
