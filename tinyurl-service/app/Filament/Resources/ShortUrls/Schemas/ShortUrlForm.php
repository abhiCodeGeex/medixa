<?php

namespace App\Filament\Resources\ShortUrls\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ShortUrlForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('long_url')
                    ->label('Destination URL')
                    ->required()
                    ->url()
                    ->rule('url:http,https')
                    ->maxLength(2048)
                    ->columnSpanFull(),
                TextInput::make('external_id')
                    ->label('External reference')
                    ->helperText('Optional: your own id for this link, e.g. a ScanLink profile number.')
                    ->maxLength(191),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->hiddenOn('create'),
            ]);
    }
}
