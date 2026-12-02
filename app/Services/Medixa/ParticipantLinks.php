<?php

namespace App\Services\Medixa;

use App\Jobs\Medixa\EnsureParticipantShortLinks;
use App\Models\Medixa\Participant;
use App\Services\ShortUrlClient;
use Illuminate\Support\Facades\Cache;

/**
 * The links printed in a participant's QR code and written to their NFC wristband.
 *
 * Short links come from the same TinyURL service as ScanLink (ShortUrlClient) and are stored on
 * the participant. When no shortener is set up, or it is unreachable, the long scan link is used,
 * so an ID always works; the short link is tried again later.
 */
class ParticipantLinks
{
    public const QR = 'qr';

    public const NFC = 'nfc';

    // After a failed attempt, page views don't call the service again for this long.
    private const RETRY_AFTER_MINUTES = 10;

    public function __construct(private readonly ShortUrlClient $client) {}

    /** Link for the QR code / ID card. */
    public function qr(Participant $participant): string
    {
        return $this->link($participant, self::QR);
    }

    /** Link for the NFC wristband (taps are logged as NFC). */
    public function nfc(Participant $participant): string
    {
        return $this->link($participant, self::NFC);
    }

    public function longUrl(Participant $participant, string $kind): string
    {
        return $kind === self::NFC ? $participant->scanUrl().'?t=nfc' : $participant->scanUrl();
    }

    /**
     * Make any missing short links now. Returns true when both exist (or shortening is off).
     * $force retries straight away even if a recent attempt failed (queued job, artisan command).
     */
    public function ensure(Participant $participant, bool $force = false): bool
    {
        if (! $this->client->isConfigured()) {
            return true;
        }

        foreach ([self::QR, self::NFC] as $kind) {
            $this->shortLink($participant, $kind, $force);
        }

        return filled($participant->qr_short_url) && filled($participant->nfc_short_url);
    }

    /**
     * Never calls the shortener during a page view: the stored short link, or the long link while
     * the background job makes one (queued at most every few minutes per participant).
     */
    private function link(Participant $participant, string $kind): string
    {
        $short = $participant->{$kind.'_short_url'};
        if (filled($short)) {
            return $short;
        }

        if ($participant->exists && $this->client->isConfigured()
            && Cache::add('medixa.short-link.queued.'.$participant->id, true, now()->addMinutes(self::RETRY_AFTER_MINUTES))) {
            EnsureParticipantShortLinks::dispatch($participant->id)->afterResponse();
        }

        return $this->longUrl($participant, $kind);
    }

    private function shortLink(Participant $participant, string $kind, bool $force): ?string
    {
        $column = $kind.'_short_url';
        if (filled($participant->{$column})) {
            return $participant->{$column};
        }
        if (! $this->client->isConfigured() || ! $participant->exists) {
            return null;
        }

        $lock = 'medixa.short-link.failed.'.$participant->id.'.'.$kind;
        if (! $force && Cache::has($lock)) {
            return null;
        }

        // external_id ties the link to this participant and kind in the TinyURL service's records.
        $short = $this->client->shorten($this->longUrl($participant, $kind), 'medixa-participant-'.$participant->id.'-'.$kind);
        if ($short === null) {
            Cache::put($lock, true, now()->addMinutes(self::RETRY_AFTER_MINUTES));

            return null;
        }

        Cache::forget($lock);
        $participant->forceFill([$column => $short])->saveQuietly();

        return $short;
    }
}
