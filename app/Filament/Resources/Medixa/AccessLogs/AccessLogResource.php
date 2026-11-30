<?php

namespace App\Filament\Resources\Medixa\AccessLogs;

use App\Filament\Resources\Medixa\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Medixa\AccessLogs\Tables\AccessLogsTable;
use App\Filament\Resources\Medixa\Concerns\AuthorizesMedixaAdmin;
use App\Models\Medixa\AccessLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Read-only view of the Medixa audit trail (medixa_access_logs). */
class AccessLogResource extends Resource
{
    use AuthorizesMedixaAdmin;

    protected static ?string $model = AccessLog::class;

    protected static ?string $slug = 'medixa/access-logs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Medixa';

    protected static ?string $navigationLabel = 'Access log';

    protected static ?string $modelLabel = 'access log entry';

    protected static ?string $pluralModelLabel = 'access log';

    protected static ?int $navigationSort = 3;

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
        return AccessLogsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAccessLogs::route('/'),
        ];
    }
}
