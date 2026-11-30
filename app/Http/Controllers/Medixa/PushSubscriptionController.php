<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Models\Medixa\PushSubscription;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Web Push subscriptions for website users (session + CSRF): POST / DELETE /care/push-subscriptions.
 * The API (/api/v1/push-subscriptions) uses the same upsert / remove helpers below.
 *
 * Body = the browser's PushSubscription.toJSON() plus optional contentEncoding and device_name:
 *   {endpoint, keys: {p256dh, auth}, contentEncoding?: 'aes128gcm'|'aesgcm', device_name?}
 */
class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $subscription = self::upsert($request->user(), self::validated($request), $request);

        return response()->json(['data' => self::present($subscription)], $subscription->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'url', 'max:2048']]);

        return response()->json(['deleted' => self::remove($request->user(), $data['endpoint'])]);
    }

    /** @return array<string, mixed> */
    public static function validated(Request $request): array
    {
        return $request->validate([
            'endpoint' => ['required', 'string', 'url', 'starts_with:https://', 'max:2048'],
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'contentEncoding' => ['nullable', 'string', 'in:aes128gcm,aesgcm'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);
    }

    /** Creates or updates the subscription for this endpoint (an endpoint belongs to one user: the latest). */
    public static function upsert(User $user, array $data, ?Request $request = null): PushSubscription
    {
        $deviceName = $data['device_name'] ?? null;
        if (blank($deviceName) && $request) {
            $deviceName = Str::limit((string) $request->userAgent(), 100, '');
        }

        return PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => PushSubscription::hashEndpoint($data['endpoint'])],
            [
                'user_id' => $user->id,
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'device_name' => filled($deviceName) ? $deviceName : null,
            ],
        );
    }

    public static function remove(User $user, string $endpoint): bool
    {
        return PushSubscription::query()
            ->where('user_id', $user->id)
            ->where('endpoint_hash', PushSubscription::hashEndpoint($endpoint))
            ->delete() > 0;
    }

    /** @return array<string, mixed> */
    public static function present(PushSubscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'device_name' => $subscription->device_name,
            'content_encoding' => $subscription->content_encoding,
            'created_at' => $subscription->created_at?->toIso8601String(),
        ];
    }
}
