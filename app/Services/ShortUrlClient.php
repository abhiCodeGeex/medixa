<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Creates short links, shared by ScanLink profile QR codes and Mavira Health patient IDs.
 *
 * 1. The separate TinyURL service (tinyurl-service/, TINYURL_SERVICE_URL + TINYURL_SERVICE_KEY)
 *    when configured: POST /api/v1/short-urls {url, external_id}. It returns the existing link
 *    when the same url + external_id were sent before, so calling again is safe.
 * 2. Otherwise the TinyURL API (SCANLINK_SHORT_URL_API_TOKEN), as ScanLink always did.
 *
 * null always means "no short link": callers keep using the long URL.
 */
class ShortUrlClient
{
    public function isConfigured(): bool
    {
        return $this->serviceConfigured() || filled(config('scanlink.short_url_api_token'));
    }

    public function serviceConfigured(): bool
    {
        return filled(config('scanlink.tinyurl_service.url')) && filled(config('scanlink.tinyurl_service.key'));
    }

    public function shorten(string $url, ?string $externalId = null): ?string
    {
        if ($this->serviceConfigured()) {
            return $this->viaService($url, $externalId);
        }

        $token = (string) config('scanlink.short_url_api_token');

        return $token !== '' ? $this->viaTinyUrlApi($url, $token) : null;
    }

    protected function viaService(string $url, ?string $externalId): ?string
    {
        try {
            $response = Http::timeout(10)
                ->withToken((string) config('scanlink.tinyurl_service.key'))
                ->acceptJson()
                ->post(rtrim((string) config('scanlink.tinyurl_service.url'), '/').'/api/v1/short-urls', array_filter([
                    'url' => $url,
                    'external_id' => $externalId,
                ], fn ($v) => $v !== null && $v !== ''));

            if (! $response->successful()) {
                return null;
            }

            $short = $response->json('data.short_url');

            return is_string($short) && $short !== '' ? $short : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function viaTinyUrlApi(string $url, string $token): ?string
    {
        try {
            // Legacy parity (classes/shortURL.php shortenUrl): TinyURL create API -
            // POST with a Bearer token, body {"url": <longUrl>}, returns data.tiny_url.
            $response = Http::timeout(10)
                ->withToken($token)
                ->acceptJson()
                ->post('https://api.tinyurl.com/create', ['url' => $url]);

            $short = $response->json('data.tiny_url');

            return is_string($short) && $short !== '' ? $short : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
