<?php

namespace App\Filament\Resources\Medixa\Participants;

use App\Filament\Resources\Medixa\Concerns\AuthorizesMedixaAdmin;
use App\Filament\Resources\Medixa\Participants\Pages\EditParticipant;
use App\Filament\Resources\Medixa\Participants\Pages\ListParticipants;
use App\Filament\Resources\Medixa\Participants\Pages\ViewParticipant;
use App\Filament\Resources\Medixa\Participants\RelationManagers\AccessGrantsRelationManager;
use App\Filament\Resources\Medixa\Participants\RelationManagers\PendingInvitationsRelationManager;
use App\Filament\Resources\Medixa\Participants\Schemas\ParticipantForm;
use App\Filament\Resources\Medixa\Participants\Schemas\ParticipantInfolist;
use App\Filament\Resources\Medixa\Participants\Tables\ParticipantsTable;
use App\Models\Medixa\Participant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Admin management of care participants: account, ID and who has access.
 * Deliberately shows no section data and no care notes (health information).
 */
class ParticipantResource extends Resource
{
    use AuthorizesMedixaAdmin;

    protected static ?string $model = Participant::class;

    protected static ?string $slug = 'medixa/participants';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Participants';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return ParticipantForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ParticipantInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ParticipantsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [
            AccessGrantsRelationManager::class,
            PendingInvitationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListParticipants::route('/'),
            'view' => ViewParticipant::route('/{record}'),
            'edit' => EditParticipant::route('/{record}/edit'),
        ];
    }
}
