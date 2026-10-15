<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['client_id', 'code', 'long_url', 'external_id', 'is_active'])]
class ShortUrl extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function shortUrl(): string
    {
        return rtrim((string) config('shortener.base_url'), '/').'/'.$this->code;
    }
}
