<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Services\AnalyticsApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The legacy analytics API hosts (scanlink.com.au, api.galatech.com.au) no longer answer; each call
 * waited up to 10s per URL on public scans, profile saves and deletes. With the API switched off
 * (the default) nothing is sent and the local fallbacks answer at once.
 */
class AnalyticsApiOffTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function with_the_api_off_no_request_is_sent_and_a_local_key_is_used(): void
    {
        Http::fake();
        $profile = Profile::factory()->create(['analytic_key' => '']);

        $key = app(AnalyticsApiService::class)->ensureAnalyticKey($profile, 'http://example.test/x/'.$profile->id);
        app(AnalyticsApiService::class)->clearItem('ANY');

        Http::assertNothingSent();
        $this->assertStringStartsWith('LOCAL-'.$profile->id.'-', (string) $key);
        $this->assertSame($key, $profile->fresh()->analytic_key);
    }

    #[Test]
    public function switched_on_it_still_calls_the_remote_api(): void
    {
        config(['scanlink.analytics_api_enabled' => true]);
        Http::fake(['*' => Http::response(['response' => true, 'item_key' => 'REMOTE123'])]);
        $profile = Profile::factory()->create(['analytic_key' => '']);

        $key = app(AnalyticsApiService::class)->ensureAnalyticKey($profile, 'http://example.test/x/'.$profile->id);

        $this->assertSame('REMOTE123', $key);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'item/addurl'));
    }

    #[Test]
    public function analytics_views_load_nothing_from_the_old_site(): void
    {
        foreach (['portal/scanalytics-charts.blade.php', 'filament/portal/pages/scan-analytics.blade.php'] as $view) {
            $this->assertStringNotContainsString('scanlink.com.au/images', file_get_contents(resource_path('views/'.$view)));
        }
    }
}
