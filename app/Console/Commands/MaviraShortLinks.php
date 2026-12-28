<?php

namespace App\Console\Commands;

use App\Models\Mavira\Patient;
use App\Services\Mavira\PatientLinks;
use App\Services\ShortUrlClient;
use Illuminate\Console\Command;

/**
 * Makes QR and wristband short links for patients that don't have them yet
 * (e.g. created before the TinyURL service was connected). Safe to re-run.
 */
class MaviraShortLinks extends Command
{
    protected $signature = 'mavira:short-links {--force : Make new short links even for patients that already have them}';

    protected $description = 'Create TinyURL short links for Mavira Health patient QR codes and NFC wristbands';

    public function handle(ShortUrlClient $client, PatientLinks $links): int
    {
        if (! $client->isConfigured()) {
            $this->error('No shortener configured. Set TINYURL_SERVICE_URL and TINYURL_SERVICE_KEY (or SCANLINK_SHORT_URL_API_TOKEN), then run `php artisan config:clear`.');

            return self::FAILURE;
        }

        $query = Patient::query();
        if ($this->option('force')) {
            Patient::query()->update(['qr_short_url' => null, 'nfc_short_url' => null]);
        } else {
            $query->where(fn ($q) => $q->whereNull('qr_short_url')->orWhereNull('nfc_short_url'));
        }

        $done = 0;
        $failed = 0;
        $query->orderBy('id')->chunkById(100, function ($patients) use ($links, &$done, &$failed): void {
            foreach ($patients as $patient) {
                $links->ensure($patient, force: true) ? $done++ : $failed++;
            }
        });

        $this->info("Short links ready for {$done} patient(s).");
        if ($failed > 0) {
            $this->warn("{$failed} patient(s) could not be shortened (service unreachable?). They keep their long links; re-run later.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
