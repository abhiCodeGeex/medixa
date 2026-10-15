<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ShortUrl;
use App\Services\ShortUrlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ShortUrlApiTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shortener.base_url' => 'https://sl.test']);

        $this->client = Client::query()->create(['name' => 'ScanLink']);
        $this->key = $this->client->issueApiKey();
    }

    private function create(array $body, ?string $key = null)
    {
        return $this->withToken($key ?? $this->key)->postJson('/api/v1/short-urls', $body);
    }

    #[Test]
    public function a_client_gets_a_short_url_and_the_record_is_saved(): void
    {
        $response = $this->create(['url' => 'https://scanlink.test/acme/123', 'external_id' => '123'])
            ->assertCreated()
            ->assertJsonPath('data.long_url', 'https://scanlink.test/acme/123')
            ->assertJsonPath('data.external_id', '123');

        $code = $response->json('data.code');

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{7}$/', $code);
        $this->assertSame('https://sl.test/'.$code, $response->json('data.short_url'));
        $this->assertDatabaseHas('short_urls', [
            'client_id' => $this->client->id,
            'code' => $code,
            'long_url' => 'https://scanlink.test/acme/123',
            'external_id' => '123',
        ]);
    }

    #[Test]
    public function asking_again_for_the_same_url_returns_the_same_link(): void
    {
        $first = $this->create(['url' => 'https://scanlink.test/acme/1', 'external_id' => '1'])->assertCreated();
        $second = $this->create(['url' => 'https://scanlink.test/acme/1', 'external_id' => '1'])->assertOk();

        $this->assertSame($first->json('data.code'), $second->json('data.code'));
        $this->assertSame(1, ShortUrl::query()->count());
    }

    #[Test]
    public function a_missing_or_wrong_key_is_refused(): void
    {
        $this->postJson('/api/v1/short-urls', ['url' => 'https://example.com'])->assertUnauthorized();
        $this->create(['url' => 'https://example.com'], 'tus_wrong')->assertUnauthorized();

        $this->client->update(['is_active' => false]);
        $this->create(['url' => 'https://example.com'])->assertUnauthorized();

        $this->assertSame(0, ShortUrl::query()->count());
    }

    #[Test]
    public function only_http_and_https_addresses_are_accepted(): void
    {
        $this->create(['url' => 'javascript:alert(1)'])->assertUnprocessable();
        $this->create(['url' => 'ftp://example.com/file'])->assertUnprocessable();
        $this->create([])->assertUnprocessable();
    }

    #[Test]
    public function a_client_cannot_read_another_clients_link(): void
    {
        $code = $this->create(['url' => 'https://example.com/a'])->json('data.code');

        $other = Client::query()->create(['name' => 'Other']);
        $otherKey = $other->issueApiKey();

        $this->withToken($otherKey)->getJson('/api/v1/short-urls/'.$code)->assertNotFound();
        $this->withToken($this->key)->getJson('/api/v1/short-urls/'.$code)->assertOk();
    }

    #[Test]
    public function opening_a_short_url_redirects_to_its_address_in_any_case(): void
    {
        $code = $this->create(['url' => 'https://example.com/brochure'])->json('data.code');

        $this->get('/'.$code)->assertRedirect('https://example.com/brochure')->assertStatus(302);
        $this->get('/'.strtolower($code))->assertRedirect('https://example.com/brochure');
    }

    #[Test]
    public function a_disabled_or_unknown_link_does_not_redirect(): void
    {
        $code = $this->create(['url' => 'https://example.com/x'])->json('data.code');
        ShortUrl::query()->where('code', $code)->update(['is_active' => false]);

        $this->get('/'.$code)->assertNotFound();
        $this->get('/ZZZZZZZ')->assertNotFound();
    }

    #[Test]
    public function codes_never_contain_look_alike_letters(): void
    {
        $service = app(ShortUrlService::class);

        foreach (range(1, 50) as $i) {
            [$link] = $service->shorten($this->client, 'https://example.com/'.$i);
            $this->assertDoesNotMatchRegularExpression('/[ILOU]/', $link->code);
        }

        $this->assertSame('7K30X11', $service->normalize('7k3oxIl'));
    }

    #[Test]
    public function the_admin_panel_has_login_and_signup(): void
    {
        $this->get('/admin/login')->assertOk();
        $this->get('/admin/register')->assertOk();
    }
}
