<?php

namespace App\Filament\Resources\Medixa\CareUsers;

use App\Enums\UserType;
use App\Filament\Resources\Medixa\CareUsers\Pages\ListCareUsers;
use App\Filament\Resources\Medixa\CareUsers\Tables\CareUsersTable;
use App\Filament\Resources\Medixa\Concerns\AuthorizesMedixaAdmin;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Care app (/care) logins: portal users, plus anyone holding access to a participant.
 * Account support only: 2FA reset, email verification, password reset link. No password editing.
 */
class CareUserResource extends Resource
{
    use AuthorizesMedixaAdmin;

    protected static ?string $model = User::class;

    protected static ?string $slug = 'medixa/care-users';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Care users';

    protected static ?string $modelLabel = 'care user';

    protected static ?int $navigationSort = 2;

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return CareUsersTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(fn (Builder $query): Builder => $query
                ->where('users.user_type', UserType::Portal->value)
                ->orWhereExists(fn ($q) => $q->from('medixa_participant_user')->whereColumn('medixa_participant_user.user_id', 'users.id')))
            ->select('users.*')
            ->selectSub(
                fn ($q) => $q->from('medixa_participant_user')->selectRaw('count(*)')->whereColumn('medixa_participant_user.user_id', 'users.id'),
                'participants_count',
            );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCareUsers::route('/'),
        ];
    }
}
