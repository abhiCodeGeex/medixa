<?php

namespace App\Filament\Resources\Medixa\Organisations;

use App\Enums\UserType;
use App\Filament\Resources\Medixa\Concerns\AuthorizesMedixaAdmin;
use App\Filament\Resources\Medixa\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Medixa\Organisations\Pages\ListOrganisations;
use App\Filament\Resources\Medixa\Organisations\Pages\ViewOrganisation;
use App\Filament\Resources\Medixa\Organisations\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Medixa\Organisations\RelationManagers\ParticipantsRelationManager;
use App\Filament\Resources\Medixa\Organisations\RelationManagers\PendingInvitationsRelationManager;
use App\Models\Medixa\Organisation;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Provider accounts: name, ABN, owner and members (level applies to every participant of the organisation). */
class OrganisationResource extends Resource
{
    use AuthorizesMedixaAdmin;

    protected static ?string $model = Organisation::class;

    protected static ?string $slug = 'medixa/organisations';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Organisations';

    protected static ?string $modelLabel = 'organisation';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    /** Participants and members hang off the organisation; not deleted from admin. */
    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('name')->required()->maxLength(255),
                Select::make('owner_user_id')
                    ->label('Owner')
                    ->relationship('owner', 'name', fn (Builder $query): Builder => $query->where('user_type', UserType::Portal->value))
                    ->getOptionLabelFromRecordUsing(fn (User $user): string => $user->name.' ('.$user->email.')')
                    ->searchable(['name', 'email'])
                    ->preload()
                    ->required()
                    ->helperText('The owner is always kept as a level '.config('medixa.manage_level', 4).' member.'),
                TextInput::make('abn')->label('ABN')->maxLength(20),
                TextInput::make('phone')->tel()->maxLength(40),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                TextEntry::make('name'),
                TextEntry::make('owner.name')->label('Owner')->helperText(fn (Organisation $record): ?string => $record->owner?->email),
                TextEntry::make('abn')->label('ABN')->placeholder('-'),
                TextEntry::make('phone')->placeholder('-'),
                TextEntry::make('members_count')->label('Members')->state(fn (Organisation $record): int => $record->members()->count()),
                TextEntry::make('participants_count')->label('Participants')->state(fn (Organisation $record): int => $record->participants()->count()),
                TextEntry::make('created_at')->label('Created')->dateTime('d/m/Y H:i'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('owner')->withCount(['members', 'participants']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('owner.name')
                    ->label('Owner')
                    ->description(fn (Organisation $record): ?string => $record->owner?->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('members_count')->label('Members')->sortable(),
                TextColumn::make('participants_count')
                    ->label('Participants')
                    ->sortable()
                    ->url(fn (Organisation $record): string => static::getUrl('view', ['record' => $record]).'?relation=1')
                    ->color('primary'),
                TextColumn::make('created_at')->label('Created')->dateTime('d/m/Y')->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            MembersRelationManager::class,
            ParticipantsRelationManager::class,
            PendingInvitationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganisations::route('/'),
            'view' => ViewOrganisation::route('/{record}'),
            'edit' => EditOrganisation::route('/{record}/edit'),
        ];
    }
}
