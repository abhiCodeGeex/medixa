<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\EquipmentType;
use App\Models\Profile;
use App\Services\ProfileQrService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * QR short links requested from the separate TinyURL service over its API.
 *
 * The service keeps its own record; ScanLink stores what it returns in profiles.shorturl,
 * exactly where the TinyURL link has always gone. Unconfigured, nothing changes.
 */
class TinyUrlServiceShorteningTest extends TestCase
{
    use RefreshDatabase;

    private const SERVICE = 'http://tinyurl-service.test';

    private function profile(string $type = 'location'): Profile
    {
        $client = Client::factory()->create(['url' => 'acme-co']);
        $typeId = (int) EquipmentType::query()->updateOrCreate(['slag' => $type], ['name' => ucfirst($type)])->id;

        return Profile::factory()->create([
            'client_id' => $client->id,
            'type_id' => $typeId,
            'name' => 'Service Test',
            'code_profile_name' => 'Service Test',
            'deleted' => 0,
            'update_or_not' => true,
            'expired_at' => now()->addYear(),
            'shorturl' => '',
        ]);
    }

    private function useService(): void
    {
        config([
            'scanlink.tinyurl_service.url' => self::SERVICE,
            'scanlink.tinyurl_service.key' => 'test-key',
            'scanlink.short_url_api_token' => 'tinyurl-token',
        ]);
    }

    #[Test]
    public function the_short_link_comes_from_the_service_and_is_saved_on_the_profile(): void
    {
        $this->useService();
        Http::fake([
            self::SERVICE.'/api/v1/short-urls' => Http::response(['data' => ['code' => '7K3QX9M', 'short_url' => self::SERVICE.'/7K3QX9M']], 201),
        ]);

        $profile = $this->profile();
        $qr = app(ProfileQrService::class);
        $short = $qr->resolveQrData($profile);

        $this->assertSame(self::SERVICE.'/7K3QX9M', $short);
        $this->assertSame(self::SERVICE.'/7K3QX9M', $profile->fresh()->shorturl);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::SERVICE.'/api/v1/short-urls'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['url'] === $qr->profileUrl($profile)
            && $request['external_id'] === (string) $profile->id);

        // The service replaces the TinyURL API; it is not called as well.
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'api.tinyurl.com'));
    }

    #[Test]
    public function a_saved_short_link_is_reused_without_calling_the_service(): void
    {
        $this->useService();
        Http::fake();

        $profile = $this->profile();
        $profile->update(['shorturl' => 'https://tinyurl.com/already-printed']);

        $this->assertSame('https://tinyurl.com/already-printed', app(ProfileQrService::class)->resolveQrData($profile->fresh()));
        Http::assertNothingSent();
    }

    #[Test]
    public function the_service_failing_falls_back_to_the_long_url_as_before(): void
    {
        $this->useService();
        Http::fake([self::SERVICE.'/*' => Http::response(['message' => 'down'], 500)]);

        $profile = $this->profile();
        $qr = app(ProfileQrService::class);

        $this->assertSame($qr->profileUrl($profile), $qr->resolveQrData($profile));
        $this->assertSame('', (string) $profile->fresh()->shorturl);
    }

    #[Test]
    public function without_the_service_configured_the_tinyurl_api_is_used_as_before(): void
    {
        config([
            'scanlink.tinyurl_service.url' => null,
            'scanlink.tinyurl_service.key' => null,
            'scanlink.short_url_api_token' => 'tinyurl-token',
        ]);
        Http::fake([
            'api.tinyurl.com/*' => Http::response(['data' => ['tiny_url' => 'https://tinyurl.com/abc123']]),
        ]);

        $profile = $this->profile();

        $this->assertSame('https://tinyurl.com/abc123', app(ProfileQrService::class)->resolveQrData($profile));
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.tinyurl.com/create');
    }

    #[Test]
    public function a_custom_qr_sends_its_own_destination_to_the_service(): void
    {
        $this->useService();
        Http::fake([
            self::SERVICE.'/api/v1/short-urls' => Http::response(['data' => ['short_url' => self::SERVICE.'/ABCDEFG']], 201),
        ]);

        $profile = $this->profile('customqr');
        $profile->update(['name' => 'https://example.com/brochure']);

        app(ProfileQrService::class)->resolveQrData($profile->fresh());

        Http::assertSent(fn (Request $request): bool => $request['url'] === 'https://example.com/brochure');
    }
}
