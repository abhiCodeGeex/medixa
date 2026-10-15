<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * An application or account using the service. ScanLink is the first; each one has its own
 * users, links and API key.
 */
#[Fillable(['name', 'is_active'])]
#[Hidden(['api_key_hash'])]
class Client extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function shortUrls(): HasMany
    {
        return $this->hasMany(ShortUrl::class);
    }

    /** Issue a new API key, replacing any previous one. The plain key is returned once and never stored. */
    public function issueApiKey(): string
    {
        $key = 'tus_'.Str::random(40);

        $this->forceFill([
            'api_key_hash' => hash('sha256', $key),
            'api_key_prefix' => substr($key, 0, 12),
        ])->save();

        return $key;
    }

    public static function findByApiKey(string $key): ?self
    {
        if ($key === '') {
            return null;
        }

        return static::query()
            ->where('api_key_hash', hash('sha256', $key))
            ->where('is_active', true)
            ->first();
    }
}
