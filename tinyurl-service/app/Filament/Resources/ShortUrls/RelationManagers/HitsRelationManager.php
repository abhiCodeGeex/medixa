<?php

namespace App\Filament\Resources\ShortUrls\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** Every time this link was opened, newest first. Read-only. */
class HitsRelationManager extends RelationManager
{
    protected static string $relationship = 'hits';

    protected static ?string $title = 'Hit history';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('hit_at', 'desc')
            ->columns([
                TextColumn::make('hit_at')->label('When')->dateTime()->sortable(),
                TextColumn::make('device')->placeholder('-'),
                TextColumn::make('platform')->label('System')->placeholder('-'),
                TextColumn::make('browser')->placeholder('-'),
                TextColumn::make('referrer_host')->label('Came from')->placeholder('Direct / QR scan'),
            ])
            ->filters([
                SelectFilter::make('device')->options(['Mobile' => 'Mobile', 'Tablet' => 'Tablet', 'Desktop' => 'Desktop']),
            ]);
    }
}
