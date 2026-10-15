<?php

namespace App\Filament\Resources\ShortUrls\Pages;

use App\Filament\Resources\ShortUrls\ShortUrlResource;
use App\Services\ShortUrlService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateShortUrl extends CreateRecord
{
    protected static string $resource = ShortUrlResource::class;

    /** Same path as the API: the code is generated, and the link belongs to the user's client. */
    protected function handleRecordCreation(array $data): Model
    {
        [$link] = app(ShortUrlService::class)->shorten(
            Auth::user()->client,
            $data['long_url'],
            filled($data['external_id'] ?? null) ? (string) $data['external_id'] : null,
        );

        return $link;
    }
}
