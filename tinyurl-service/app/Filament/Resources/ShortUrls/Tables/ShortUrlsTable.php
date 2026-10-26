<?php

namespace App\Filament\Resources\ShortUrls\Tables;

use App\Models\ShortUrl;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ShortUrlsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Short URL')
                    ->formatStateUsing(fn (ShortUrl $record): string => $record->shortUrl())
                    ->copyable()
                    ->copyableState(fn (ShortUrl $record): string => $record->shortUrl())
                    ->searchable(),
                TextColumn::make('long_url')
                    ->label('Destination URL')
                    ->limit(60)
                    ->tooltip(fn (ShortUrl $record): string => $record->long_url)
                    ->searchable(),
                TextColumn::make('external_id')
                    ->label('External reference')
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('hits_count')
                    ->label('Hits')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_hit_at')
                    ->label('Last hit')
                    ->since()
                    ->dateTimeTooltip()
                    ->placeholder('Never')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Active'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Active'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
