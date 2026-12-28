<?php

namespace App\Filament\Resources\Mavira\Owners;

use App\Filament\Resources\Mavira\Concerns\AuthorizesMaviraAdmin;
use App\Filament\Resources\Mavira\Owners\Pages\CreateOwner;
use App\Filament\Resources\Mavira\Owners\Pages\EditOwner;
use App\Filament\Resources\Mavira\Owners\Pages\ListOwners;
use App\Filament\Resources\Mavira\Owners\Pages\ViewOwner;
use App\Filament\Resources\Mavira\Owners\RelationManagers\PatientsRelationManager;
use App\Filament\Resources\Mavira\Owners\RelationManagers\UsersRelationManager;
use App\Models\Mavira\Invitation;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use UnitEnum;

/**
 * Mavira Health owners (docs/owners-patients-spec.md, 6b): an owner is the organisation (business name,
 * ABN, phone on the owner record). The owner page manages their users and lists their patients.
 */
class OwnerResource extends Resource
{
    use AuthorizesMaviraAdmin;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'mavira/owners';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Mavira Health';

    protected static ?string $navigationLabel = 'Owners';

    protected static ?string $modelLabel = 'owner';

    protected static ?string $pluralModelLabel = 'owners';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return static::maviraAdmin();
    }

    /** Owners are disabled, not deleted (their patients and users hang off them). */
    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('users.care_account', User::CARE_OWNER)
            ->select('users.*')
            ->selectSub(AccountStatus::pendingInvitesSubquery(), 'pending_invites');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner')
                ->description(fn (string $operation): ?string => $operation === 'create'
                    ? 'The owner gets an email with a link to set their password (valid '.Invitation::VALID_DAYS.' days).'
                    : null)
                ->columns(2)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        // On create CareAccounts::createOwner decides (an existing non-care account
                        // becomes an owner); on edit the email must stay unique.
                        ->rules(fn (string $operation, ?User $record): array => $operation === 'edit'
                            ? [Rule::unique('users', 'email')->ignore($record?->getKey())]
                            : []),
                    TextInput::make('business_name')->label('Business name')->maxLength(255),
                    TextInput::make('abn')->label('ABN')->maxLength(20),
                    TextInput::make('phone')->tel()->maxLength(40),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Owner')
                ->columns(3)
                ->schema([
                    TextEntry::make('name'),
                    TextEntry::make('email')->copyable(),
                    TextEntry::make('status')
                        ->badge()
                        ->state(fn (User $record): string => AccountStatus::label(AccountStatus::of($record)))
                        ->color(fn (User $record): string => AccountStatus::color(AccountStatus::of($record))),
                    TextEntry::make('business_name')->label('Business name')->placeholder('-'),
                    TextEntry::make('abn')->label('ABN')->placeholder('-'),
                    TextEntry::make('phone')->placeholder('-'),
                    TextEntry::make('patients_count')->label('Patients')
                        ->state(fn (User $record): int => $record->ownedPatients()->count()),
                    TextEntry::make('users_count')->label('Users')
                        ->state(fn (User $record): int => $record->careUsers()->count()),
                    IconEntry::make('two_factor')->label('2FA')->boolean()
                        ->state(fn (User $record): bool => filled($record->getRawOriginal('app_authentication_secret'))),
                    TextEntry::make('created_at')->label('Created')->dateTime('d/m/Y H:i'),
                    TextEntry::make('care_disabled_at')->label('Disabled')->dateTime('d/m/Y H:i')
                        ->visible(fn (User $record): bool => $record->care_disabled_at !== null),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount(['ownedPatients', 'careUsers']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('business_name')->label('Business name')->searchable()->sortable()->placeholder('-'),
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('owned_patients_count')->label('Patients')->sortable(),
                TextColumn::make('care_users_count')->label('Users')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (User $record): string => AccountStatus::label(AccountStatus::of($record)))
                    ->color(fn (User $record): string => AccountStatus::color(AccountStatus::of($record))),
                TextColumn::make('created_at')->label('Created')->dateTime('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(AccountStatus::LABELS)
                    ->query(fn (Builder $query, array $data): Builder => AccountStatus::filter($query, $data['value'] ?? null)),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ActionGroup::make(OwnerActions::all()),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            UsersRelationManager::class,
            PatientsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOwners::route('/'),
            'create' => CreateOwner::route('/create'),
            'view' => ViewOwner::route('/{record}'),
            'edit' => EditOwner::route('/{record}/edit'),
        ];
    }
}
