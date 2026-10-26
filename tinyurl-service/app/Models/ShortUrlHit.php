<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['short_url_id', 'client_id', 'hit_at', 'device', 'browser', 'platform', 'referrer_host', 'ip_address'])]
class ShortUrlHit extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['hit_at' => 'datetime'];
    }

    public function shortUrl(): BelongsTo
    {
        return $this->belongsTo(ShortUrl::class);
    }
}
