<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Models\Client;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('api_key_prefix')
                    ->label('API key')
                    ->formatStateUsing(fn (?string $state): string => $state ? $state.'…' : '')
                    ->placeholder('No key issued yet'),
                TextColumn::make('short_urls_count')
                    ->label('Short URLs')
                    ->counts('shortUrls'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->recordActions([
                Action::make('generateApiKey')
                    ->label(fn (Client $record): string => $record->api_key_prefix ? 'New API key' : 'Generate API key')
                    ->icon('heroicon-o-key')
                    ->requiresConfirmation()
                    ->modalDescription('Any key issued before stops working immediately. The new key is shown once - copy it into the calling application.')
                    ->action(function (Client $record): void {
                        $key = $record->issueApiKey();

                        Notification::make()
                            ->title('New API key')
                            ->body($key)
                            ->success()
                            ->persistent()
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }
}
