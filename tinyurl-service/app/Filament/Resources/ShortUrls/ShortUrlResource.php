<?php

namespace App\Filament\Resources\ShortUrls;

use App\Filament\Resources\ShortUrls\Pages\CreateShortUrl;
use App\Filament\Resources\ShortUrls\Pages\EditShortUrl;
use App\Filament\Resources\ShortUrls\Pages\ListShortUrls;
use App\Filament\Resources\ShortUrls\Pages\ViewShortUrl;
use App\Filament\Resources\ShortUrls\RelationManagers\HitsRelationManager;
use App\Filament\Resources\ShortUrls\Schemas\ShortUrlForm;
use App\Filament\Resources\ShortUrls\Schemas\ShortUrlInfolist;
use App\Filament\Resources\ShortUrls\Tables\ShortUrlsTable;
use App\Models\ShortUrl;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ShortUrlResource extends Resource
{
    protected static ?string $model = ShortUrl::class;

    protected static ?string $modelLabel = 'short URL';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static ?string $recordTitleAttribute = 'code';

    /** A user only ever sees their own client's links. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('client_id', Auth::user()?->client_id);
    }

    public static function form(Schema $schema): Schema
    {
        return ShortUrlForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ShortUrlInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ShortUrlsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            HitsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShortUrls::route('/'),
            'create' => CreateShortUrl::route('/create'),
            'view' => ViewShortUrl::route('/{record}'),
            'edit' => EditShortUrl::route('/{record}/edit'),
        ];
    }
}
