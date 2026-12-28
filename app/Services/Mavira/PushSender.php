<?php

namespace App\Services\Mavira;

use App\Models\Mavira\PushSubscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends Web Push notifications to a user's registered browsers / mobile app installs.
 * Uses the VAPID keys in config('mavira.push'). Without keys it only logs (local/dev).
 * Expired endpoints (404/410) are removed.
 *
 * Payload shape (read by the service worker public/mavira-sw.js):
 *   {title, body, url, tag}
 */
class PushSender
{
    /** @var list<array{user_id:int, title:string, body:string, url:?string}> Sent messages (for tests / debugging). */
    public static array $sent = [];

    public function isConfigured(): bool
    {
        return filled(config('mavira.push.public_key')) && filled(config('mavira.push.private_key'));
    }

    /** @return int number of subscriptions the message was handed to */
    public function sendToUser(User $user, string $title, string $body, ?string $url = null, ?string $tag = null): int
    {
        $all = PushSubscription::query()->where('user_id', $user->id)->get();
        self::$sent[] = ['user_id' => (int) $user->id, 'title' => $title, 'body' => $body, 'url' => $url];

        // Native phone / watch apps: Firebase Cloud Messaging device tokens.
        $fcm = app(FcmSender::class);
        foreach ($all->where('channel', 'fcm') as $device) {
            $fcm->send($device, $title, $body, $url, $tag);
        }

        $subscriptions = $all->where('channel', '!=', 'fcm')->values();
        if ($subscriptions->isEmpty()) {
            return $all->count();
        }

        if (! $this->isConfigured() || app()->runningUnitTests()) {
            Log::info('Mavira Health push (not sent: '.($this->isConfigured() ? 'testing' : 'no VAPID keys').')', ['user' => $user->id, 'title' => $title]);

            return $all->count();
        }

        $webPush = new WebPush(['VAPID' => [
            'subject' => (string) config('mavira.push.subject'),
            'publicKey' => (string) config('mavira.push.public_key'),
            'privateKey' => (string) config('mavira.push.private_key'),
        ]], ['TTL' => 3600], 10);

        $payload = json_encode(['title' => $title, 'body' => $body, 'url' => $url, 'tag' => $tag], JSON_UNESCAPED_SLASHES);

        foreach ($subscriptions as $subscription) {
            $webPush->queueNotification(Subscription::create([
                'endpoint' => $subscription->endpoint,
                'publicKey' => $subscription->public_key,
                'authToken' => $subscription->auth_token,
                'contentEncoding' => $subscription->content_encoding ?: 'aes128gcm',
            ]), $payload);
        }

        foreach ($webPush->flush() as $report) {
            $hash = PushSubscription::hashEndpoint($report->getEndpoint());
            if ($report->isSuccess()) {
                PushSubscription::query()->where('endpoint_hash', $hash)->update(['last_used_at' => now()]);
            } elseif ($report->isSubscriptionExpired()) {
                PushSubscription::query()->where('endpoint_hash', $hash)->delete();
            } else {
                Log::warning('Mavira Health push failed', ['reason' => $report->getReason()]);
            }
        }

        return $subscriptions->count();
    }
}
