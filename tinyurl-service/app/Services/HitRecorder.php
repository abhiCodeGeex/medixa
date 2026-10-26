<?php

namespace App\Services;

use App\Models\ShortUrl;
use App\Models\ShortUrlHit;
use Illuminate\Support\Facades\DB;

/**
 * Records one opening of a short link. Called after the redirect has been sent, so it never
 * slows the visitor down; a failure here is logged and never affects the redirect.
 */
class HitRecorder
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|skype|curl|wget|python|httpclient|headless|monitor|uptime/i';

    /**
     * @param  array{user_agent: string, referrer: string, ip: ?string}  $visit
     */
    public function record(ShortUrl $link, array $visit): void
    {
        $agent = $visit['user_agent'];

        // Link previews and crawlers are not people opening the link.
        if ($agent === '' || preg_match(self::BOTS, $agent)) {
            return;
        }

        $referrerHost = parse_url($visit['referrer'], PHP_URL_HOST);

        DB::transaction(function () use ($link, $agent, $referrerHost, $visit): void {
            ShortUrlHit::query()->create([
                'short_url_id' => $link->getKey(),
                'client_id' => $link->client_id,
                'hit_at' => now(),
                'device' => self::device($agent),
                'browser' => self::browser($agent),
                'platform' => self::platform($agent),
                'referrer_host' => is_string($referrerHost) ? substr($referrerHost, 0, 255) : null,
                'ip_address' => $visit['ip'],
            ]);

            ShortUrl::query()->whereKey($link->getKey())->update([
                'hits_count' => DB::raw('hits_count + 1'),
                'last_hit_at' => now(),
            ]);
        });
    }

    public static function device(string $agent): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $agent)) {
            return 'Tablet';
        }

        if (preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|windows phone/i', $agent)) {
            return 'Mobile';
        }

        return 'Desktop';
    }

    public static function browser(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/SamsungBrowser/i', $agent) => 'Samsung Internet',
            (bool) preg_match('/Edg(e|A|iOS)?\//i', $agent) => 'Edge',
            (bool) preg_match('/OPR\/|Opera/i', $agent) => 'Opera',
            (bool) preg_match('/FxiOS|Firefox\//i', $agent) => 'Firefox',
            (bool) preg_match('/CriOS|Chrome\//i', $agent) => 'Chrome',
            (bool) preg_match('/Safari\//i', $agent) => 'Safari',
            default => 'Other',
        };
    }

    public static function platform(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/iPhone|iPad|iPod/i', $agent) => 'iOS',
            (bool) preg_match('/Android/i', $agent) => 'Android',
            (bool) preg_match('/Windows/i', $agent) => 'Windows',
            (bool) preg_match('/Mac OS X|Macintosh/i', $agent) => 'macOS',
            (bool) preg_match('/CrOS/i', $agent) => 'ChromeOS',
            (bool) preg_match('/Linux/i', $agent) => 'Linux',
            default => 'Other',
        };
    }
}
