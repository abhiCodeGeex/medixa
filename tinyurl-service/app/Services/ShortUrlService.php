<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ShortUrl;
use Illuminate\Database\UniqueConstraintViolationException;

class ShortUrlService
{
    /** Digits and A-Z without I, L, O and U: 32 characters. */
    public const ALPHABET = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    /** Letters never issued, read as the digit someone typing them most likely meant. */
    protected const LOOK_ALIKES = ['I' => '1', 'L' => '1', 'O' => '0'];

    protected const ATTEMPTS = 8;

    /**
     * A short link for this client and URL. The same URL with the same external id returns the
     * link already issued instead of a second one.
     *
     * @return array{0: ShortUrl, 1: bool} the link, and whether it was created by this call
     */
    public function shorten(Client $client, string $longUrl, ?string $externalId = null): array
    {
        $existing = $client->shortUrls()
            ->where('long_url', $longUrl)
            ->where('external_id', $externalId)
            ->first();

        if ($existing) {
            return [$existing, false];
        }

        for ($attempt = 0; $attempt < self::ATTEMPTS; $attempt++) {
            try {
                $link = $client->shortUrls()->create([
                    'code' => $this->mint(),
                    'long_url' => $longUrl,
                    'external_id' => $externalId,
                    'is_active' => true,
                ]);

                return [$link, true];
            } catch (UniqueConstraintViolationException) {
                // The code collided; roll another.
            }
        }

        throw new \RuntimeException('Could not create a unique short code.');
    }

    /** "7k3qx9m", "7K3QX9M" and "7K3QX9O" (O typed for 0) are the same code. */
    public function normalize(string $code): string
    {
        return strtr(strtoupper(trim($code)), self::LOOK_ALIKES);
    }

    /** The active link for a scanned or typed code, or null. */
    public function resolve(string $code): ?ShortUrl
    {
        $code = $this->normalize($code);

        if ($code === '') {
            return null;
        }

        return ShortUrl::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->whereHas('client', fn ($query) => $query->where('is_active', true))
            ->first();
    }

    protected function mint(): string
    {
        $length = max(4, (int) config('shortener.length', 7));
        $max = strlen(self::ALPHABET) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)];
        }

        return $code;
    }
}
