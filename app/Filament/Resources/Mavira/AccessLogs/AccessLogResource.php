<?php

namespace App\Filament\Resources\Mavira\AccessLogs;

use App\Filament\Resources\Mavira\AccessLogs\Pages\ListAccessLogs;
use App\Filament\Resources\Mavira\AccessLogs\Tables\AccessLogsTable;
use App\Filament\Resources\Mavira\Concerns\AuthorizesMaviraAdmin;
use App\Models\Mavira\AccessLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Read-only view of the Mavira Health audit trail (mavira_access_logs). */
class AccessLogResource extends Resource
{
    use AuthorizesMaviraAdmin;

    protected static ?string $model = AccessLog::class;

    protected static ?string $slug = 'mavira/access-logs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Mavira Health';

    protected static ?string $navigationLabel = 'Access log';

    protected static ?string $modelLabel = 'access log entry';

    protected static ?string $pluralModelLabel = 'access log';

    protected static ?int $navigationSort = 4;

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
