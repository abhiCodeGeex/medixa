<?php

namespace App\Services\Medixa;

use App\Jobs\Medixa\EnsurePatientShortLinks;
use App\Models\Medixa\Patient;
use App\Services\ShortUrlClient;
use Illuminate\Support\Facades\Cache;

/**
 * The links printed in a patient's QR code and written to their NFC wristband.
 *
 * Short links come from the same TinyURL service as ScanLink (ShortUrlClient) and are stored on
 * the patient. When no shortener is set up, or it is unreachable, the long scan link is used,
 * so an ID always works; the short link is tried again later.
 */
class PatientLinks
{
    public const QR = 'qr';

    public const NFC = 'nfc';

    // After a failed attempt, page views don't call the service again for this long.
    private const RETRY_AFTER_MINUTES = 10;

    public function __construct(private readonly ShortUrlClient $client) {}

    /** Link for the QR code / ID card. */
    public function qr(Patient $patient): string
    {
        return $this->link($patient, self::QR);
    }

    /** Link for the NFC wristband (taps are logged as NFC). */
    public function nfc(Patient $patient): string
    {
        return $this->link($patient, self::NFC);
    }

    public function longUrl(Patient $patient, string $kind): string
    {
        return $kind === self::NFC ? $patient->scanUrl().'?t=nfc' : $patient->scanUrl();
    }

    /**
     * Make any missing short links now. Returns true when both exist (or shortening is off).
     * $force retries straight away even if a recent attempt failed (queued job, artisan command).
     */
    public function ensure(Patient $patient, bool $force = false): bool
    {
        if (! $this->client->isConfigured()) {
            return true;
        }

        foreach ([self::QR, self::NFC] as $kind) {
            $this->shortLink($patient, $kind, $force);
        }

        return filled($patient->qr_short_url) && filled($patient->nfc_short_url);
    }

    /**
     * Never calls the shortener during a page view: the stored short link, or the long link while
     * the background job makes one (queued at most every few minutes per patient).
     */
    private function link(Patient $patient, string $kind): string
    {
        $short = $patient->{$kind.'_short_url'};
        if (filled($short)) {
            return $short;
        }

        if ($patient->exists && $this->client->isConfigured()
            && Cache::add('medixa.short-link.queued.'.$patient->id, true, now()->addMinutes(self::RETRY_AFTER_MINUTES))) {
            EnsurePatientShortLinks::dispatch($patient->id)->afterResponse();
        }

        return $this->longUrl($patient, $kind);
    }

    private function shortLink(Patient $patient, string $kind, bool $force): ?string
    {
        $column = $kind.'_short_url';
        if (filled($patient->{$column})) {
            return $patient->{$column};
        }
        if (! $this->client->isConfigured() || ! $patient->exists) {
            return null;
        }

        $lock = 'medixa.short-link.failed.'.$patient->id.'.'.$kind;
        if (! $force && Cache::has($lock)) {
            return null;
        }

        // external_id ties the link to this patient and kind in the TinyURL service's records.
        $short = $this->client->shorten($this->longUrl($patient, $kind), 'medixa-patient-'.$patient->id.'-'.$kind);
        if ($short === null) {
            Cache::put($lock, true, now()->addMinutes(self::RETRY_AFTER_MINUTES));

            return null;
        }

        Cache::forget($lock);
        $patient->forceFill([$column => $short])->saveQuietly();

        return $short;
    }
}
