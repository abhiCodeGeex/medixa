<?php

namespace App\Filament\Resources\ShortUrls\Schemas;

use App\Models\ShortUrl;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ShortUrlInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('short_url')
                    ->label('Short URL')
                    ->state(fn (ShortUrl $record): string => $record->shortUrl())
                    ->copyable(),
                TextEntry::make('code'),
                TextEntry::make('long_url')
                    ->label('Destination URL')
                    ->columnSpanFull(),
                TextEntry::make('external_id')
                    ->label('External reference')
                    ->placeholder('-'),
                IconEntry::make('is_active')
                    ->label('Active')
                    ->boolean(),
                TextEntry::make('hits_count')
                    ->label('Total hits')
                    ->numeric(),
                TextEntry::make('last_hit_at')
                    ->label('Last hit')
                    ->dateTime()
                    ->placeholder('Never'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
