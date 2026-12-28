<?php

namespace App\Services\Mavira;

use App\Models\Mavira\PushSubscription;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging (HTTP v1) for native apps: Android, iOS (via APNs in Firebase),
 * Wear OS and watchOS companion apps. Needs a Firebase service-account JSON file:
 *   MAVIRA_FCM_CREDENTIALS=/var/www/html/storage/app/private/firebase-service-account.json
 * Without it, messages are only logged.
 */
class FcmSender
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function credentials(): ?array
    {
        $path = (string) config('mavira.fcm.credentials');
        if ($path === '' || ! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) && isset($json['client_email'], $json['private_key'], $json['project_id']) ? $json : null;
    }

    public function isConfigured(): bool
    {
        return $this->credentials() !== null;
    }

    /** Sends to one FCM device token. Returns false (and removes the token) when Firebase says it is gone. */
    public function send(PushSubscription $device, string $title, string $body, ?string $url = null, ?string $tag = null): bool
    {
        $credentials = $this->credentials();
        $token = substr((string) $device->endpoint, strlen('fcm:'));

        if ($credentials === null) {
            Log::info('Mavira Health FCM (not sent: no credentials)', ['device' => $device->id, 'title' => $title]);

            return true;
        }

        $response = Http::withToken($this->accessToken($credentials))
            ->timeout(10)
            ->post('https://fcm.googleapis.com/v1/projects/'.$credentials['project_id'].'/messages:send', [
                'message' => [
                    'token' => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_filter(['url' => (string) $url, 'tag' => (string) $tag]),
                    'android' => ['priority' => 'HIGH', 'notification' => array_filter(['tag' => $tag, 'channel_id' => 'mavira_alerts'])],
                    'apns' => ['headers' => ['apns-priority' => '10'], 'payload' => ['aps' => ['sound' => 'default']]],
                ],
            ]);

        if ($response->successful()) {
            $device->forceFill(['last_used_at' => now()])->saveQuietly();

            return true;
        }

        $status = (string) data_get($response->json(), 'error.status');
        if ($response->status() === 404 || in_array($status, ['NOT_FOUND', 'UNREGISTERED'], true)) {
            $device->delete();

            return false;
        }

        Log::warning('Mavira Health FCM failed', ['status' => $response->status(), 'error' => $status]);

        return false;
    }

    /** OAuth access token from the service account (signed JWT grant), cached for 50 minutes. */
    private function accessToken(array $credentials): string
    {
        return Cache::remember('mavira.fcm.token.'.md5($credentials['client_email']), now()->addMinutes(50), function () use ($credentials): string {
            $now = time();
            $segments = [
                $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->base64Url(json_encode([
                    'iss' => $credentials['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => 'https://oauth2.googleapis.com/token',
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];

            openssl_sign(implode('.', $segments), $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
            $jwt = implode('.', $segments).'.'.$this->base64Url($signature);

            $response = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ])->throw();

            return (string) $response->json('access_token');
        });
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
