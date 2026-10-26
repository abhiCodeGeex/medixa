<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['client_id', 'code', 'long_url', 'external_id', 'is_active'])]
class ShortUrl extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits_count' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function hits(): HasMany
    {
        return $this->hasMany(ShortUrlHit::class);
    }

    public function shortUrl(): string
    {
        return rtrim((string) config('shortener.base_url'), '/').'/'.$this->code;
    }
}
