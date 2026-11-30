<?php

namespace Tests\Feature\Medixa\Api;

use App\Models\Medixa\PushSubscription;
use App\Services\Medixa\PushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Medixa\MedixaTestHelpers;
use Tests\TestCase;

/** Native phone / watch apps register FCM tokens; alerts go out through Firebase. */
class NativeDevicePushTest extends TestCase
{
    use MedixaTestHelpers, RefreshDatabase;

    private const TOKEN = 'fcm-device-token-abcdefghijklmnopqrstuvwxyz';

    public function test_device_registration_upserts_and_deletes(): void
    {
        $user = $this->careUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/devices', ['fcm_token' => self::TOKEN, 'platform' => 'wearos', 'device_name' => 'Pixel Watch'])
            ->assertCreated()->assertJson(['platform' => 'wearos']);
        $this->postJson('/api/v1/devices', ['fcm_token' => self::TOKEN, 'platform' => 'wearos'])->assertOk();
        $this->assertSame(1, PushSubscription::query()->where('channel', 'fcm')->count());

        $this->postJson('/api/v1/devices', ['fcm_token' => self::TOKEN, 'platform' => 'blackberry'])->assertUnprocessable();

        $this->deleteJson('/api/v1/devices', ['fcm_token' => self::TOKEN])->assertOk()->assertJson(['deleted' => true]);
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_alerts_are_sent_through_fcm_with_a_service_account(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $path = storage_path('framework/testing/fcm-test.json');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, json_encode(['project_id' => 'medixa-test', 'client_email' => 'svc@medixa-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['medixa.fcm.credentials' => $path]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/medixa-test/messages/1']),
        ]);

        $user = $this->careUser();
        PushSubscription::query()->create([
            'user_id' => $user->id, 'channel' => 'fcm', 'platform' => 'android',
            'endpoint' => 'fcm:'.self::TOKEN, 'endpoint_hash' => PushSubscription::hashEndpoint('fcm:'.self::TOKEN),
            'content_encoding' => 'fcm',
        ]);

        app(PushSender::class)->sendToUser($user, 'URGENT', 'A responder needs carers', 'https://medixa.test/care', 'tag-1');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm.googleapis.com/v1/projects/medixa-test/messages:send')
            && $request['message']['token'] === self::TOKEN
            && $request['message']['notification']['title'] === 'URGENT'
            && $request->hasHeader('Authorization', 'Bearer ya29.test'));

        @unlink($path);
    }

    public function test_unregistered_device_tokens_are_removed(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $pem);
        $path = storage_path('framework/testing/fcm-test2.json');
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, json_encode(['project_id' => 'medixa-test', 'client_email' => 'svc2@medixa-test.iam.gserviceaccount.com', 'private_key' => $pem]));
        config(['medixa.fcm.credentials' => $path]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.test2']),
            'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'UNREGISTERED']], 404),
        ]);

        $user = $this->careUser();
        PushSubscription::query()->create([
            'user_id' => $user->id, 'channel' => 'fcm', 'platform' => 'ios',
            'endpoint' => 'fcm:'.self::TOKEN, 'endpoint_hash' => PushSubscription::hashEndpoint('fcm:'.self::TOKEN),
        ]);

        app(PushSender::class)->sendToUser($user, 'Hi', 'Body');

        $this->assertSame(0, PushSubscription::query()->count());
        @unlink($path);
    }
}
