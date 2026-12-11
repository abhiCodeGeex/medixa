<?php

namespace App\Filament\Resources\Medixa\Participants\Schemas;

use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ParticipantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Patient')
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
                    ]),
                Section::make('Owner')
                    ->schema([
                        Select::make('owner_user_id')
                            ->label('Owner')
                            ->relationship(
                                'owner',
                                'name',
                                fn (Builder $query): Builder => $query->where('care_account', User::CARE_OWNER),
                            )
                            ->getOptionLabelFromRecordUsing(fn (User $record): string => $record->name
                                .($record->business_name ? ' - '.$record->business_name : '')
                                .' ('.$record->email.')')
                            ->searchable(['name', 'email', 'business_name'])
                            ->preload()
                            ->required()
                            ->live()
                            // Users belong to one owner: a new owner starts with none of the old owner's users.
                            ->afterStateUpdated(fn (Set $set) => $set('assigned_users', [])),
                    ]),
                Section::make('Users')
                    ->description('The owner\'s users who can open this patient. Each user\'s role and Edit Profile apply to all their patients (set on the owner page).')
                    ->schema([
                        Select::make('assigned_users')
                            ->hiddenLabel()
                            ->multiple()
                            ->searchable()
                            ->options(fn (Get $get): array => static::userOptions($get('owner_user_id'))),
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

    /** The owner's users: "Name (email) - Role[, Edit Profile]". @return array<int, string> */
    public static function userOptions(mixed $ownerId): array
    {
        if (blank($ownerId)) {
            return [];
        }

        return User::query()
            ->where('care_account', User::CARE_USER)
            ->where('owner_id', (int) $ownerId)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'care_account', 'owner_id', 'care_role', 'can_edit'])
            ->mapWithKeys(fn (User $user): array => [
                $user->id => static::userLabel($user),
            ])
            ->all();
    }

    public static function userLabel(User $user): string
    {
        return $user->name.' ('.$user->email.') - '.($user->careRoleLabel() ?? '-').($user->can_edit ? ', Edit Profile' : '');
    }
}
