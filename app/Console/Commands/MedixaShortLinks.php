<?php

namespace App\Console\Commands;

use App\Models\Medixa\Participant;
use App\Services\Medixa\ParticipantLinks;
use App\Services\ShortUrlClient;
use Illuminate\Console\Command;

/**
 * Makes QR and wristband short links for participants that don't have them yet
 * (e.g. created before the TinyURL service was connected). Safe to re-run.
 */
class MedixaShortLinks extends Command
{
    protected $signature = 'medixa:short-links {--force : Make new short links even for participants that already have them}';

    protected $description = 'Create TinyURL short links for Medixa participant QR codes and NFC wristbands';

    public function handle(ShortUrlClient $client, ParticipantLinks $links): int
    {
        if (! $client->isConfigured()) {
            $this->error('No shortener configured. Set TINYURL_SERVICE_URL and TINYURL_SERVICE_KEY (or SCANLINK_SHORT_URL_API_TOKEN), then run `php artisan config:clear`.');

            return self::FAILURE;
        }

        $query = Participant::query();
        if ($this->option('force')) {
            Participant::query()->update(['qr_short_url' => null, 'nfc_short_url' => null]);
        } else {
            $query->where(fn ($q) => $q->whereNull('qr_short_url')->orWhereNull('nfc_short_url'));
        }

        $done = 0;
        $failed = 0;
        $query->orderBy('id')->chunkById(100, function ($participants) use ($links, &$done, &$failed): void {
            foreach ($participants as $participant) {
                $links->ensure($participant, force: true) ? $done++ : $failed++;
            }
        });

        $this->info("Short links ready for {$done} participant(s).");
        if ($failed > 0) {
            $this->warn("{$failed} participant(s) could not be shortened (service unreachable?). They keep their long links; re-run later.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
