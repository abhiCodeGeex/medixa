<?php

namespace App\Filament\Resources\Mavira\AccessLogs\Pages;

use App\Filament\Resources\Mavira\AccessLogs\AccessLogResource;
use Filament\Resources\Pages\ListRecords;

class ListAccessLogs extends ListRecords
{
    protected static string $resource = AccessLogResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
