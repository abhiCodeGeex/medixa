<?php

namespace Tests\Feature\Mavira\Api;

use App\Models\Mavira\PushSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Mavira\MaviraTestHelpers;
use Tests\TestCase;

class PushAndAppTest extends TestCase
{
    use MaviraTestHelpers, RefreshDatabase;

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mavira.two_factor_required_from_level' => 0]);
    }

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'endpoint' => self::ENDPOINT,
            'keys' => ['p256dh' => 'BPublicKey', 'auth' => 'authSecret'],
        ], $overrides);
    }

    public function test_api_push_subscription_upsert_and_delete(): void
    {
        $user = $this->careUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/push-subscriptions', $this->payload(['device_name' => 'Pixel']))->assertCreated();
        $this->postJson('/api/v1/push-subscriptions', $this->payload(['keys' => ['auth' => 'newAuth'], 'contentEncoding' => 'aesgcm']))->assertOk();

        $sub = PushSubscription::query()->sole();
        $this->assertSame($user->id, $sub->user_id);
        $this->assertSame(PushSubscription::hashEndpoint(self::ENDPOINT), $sub->endpoint_hash);
        $this->assertSame('newAuth', $sub->auth_token);
        $this->assertSame('aesgcm', $sub->content_encoding);

        $this->postJson('/api/v1/push-subscriptions', ['endpoint' => 'http://insecure.test/x', 'keys' => ['p256dh' => 'a', 'auth' => 'b']])->assertStatus(422);

        $this->deleteJson('/api/v1/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertOk()->assertJsonPath('deleted', true);
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_web_push_subscription_upsert_and_delete(): void
    {
        $user = $this->careUser();

        $this->assertContains($this->postJson('/care/push-subscriptions', $this->payload())->status(), [302, 401]);
        $this->assertSame(0, PushSubscription::query()->count());

        $this->actingAs($user)->postJson('/care/push-subscriptions', $this->payload())->assertCreated();
        $this->actingAs($user)->postJson('/care/push-subscriptions', $this->payload())->assertOk();
        $this->assertSame(1, PushSubscription::query()->where('user_id', $user->id)->count());

        // Another user cannot remove it.
        $this->actingAs($this->careUser())->deleteJson('/care/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertJsonPath('deleted', false);
        $this->actingAs($user)->deleteJson('/care/push-subscriptions', ['endpoint' => self::ENDPOINT])->assertJsonPath('deleted', true);
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_app_shell_page_links_manifest(): void
    {
        config(['mavira.push.public_key' => 'BTestVapidKey']);

        $this->get('/care/app')->assertOk()
            ->assertSee('<link rel="manifest" href="/mavira.webmanifest">', false)
            ->assertSee('name="mavira-vapid-key" content="BTestVapidKey"', false)
            ->assertSee('/js/mavira-app.js', false);
    }

    public function test_manifest_service_worker_and_icons_exist(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('mavira.webmanifest')), true);
        $this->assertSame('Mavira Health', $manifest['name']);
        $this->assertSame('/care/app', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);

        foreach (['mavira-sw.js', 'js/mavira-app.js', 'js/mavira-push.js', 'images/mavira/app-icon-192.png', 'images/mavira/app-icon-512.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $sw = (string) file_get_contents(public_path('mavira-sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
    }
}
