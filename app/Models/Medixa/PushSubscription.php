<?php

namespace App\Models\Medixa;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A browser / mobile-app Web Push endpoint for a user. */
class PushSubscription extends Model
{
    protected $table = 'medixa_push_subscriptions';

    protected $fillable = ['user_id', 'channel', 'platform', 'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'content_encoding', 'device_name', 'last_used_at'];

    protected $hidden = ['auth_token', 'public_key'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }
}
