<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Medixa\PushSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Native app devices (Android, iOS, Wear OS, watchOS) register their Firebase Cloud Messaging
 * token here to receive alerts. Browsers / the PWA use /push-subscriptions (Web Push) instead.
 */
class DeviceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'fcm_token' => ['required', 'string', 'min:20', 'max:4096'],
            'platform' => ['required', 'in:android,ios,wearos,watchos'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        $endpoint = 'fcm:'.$data['fcm_token'];
        $hash = PushSubscription::hashEndpoint($endpoint);

        $device = PushSubscription::query()->where('endpoint_hash', $hash)->first();
        $created = $device === null;

        $device ??= new PushSubscription(['endpoint_hash' => $hash]);
        $device->fill([
            'user_id' => $request->user()->id,
            'channel' => 'fcm',
            'platform' => $data['platform'],
            'endpoint' => $endpoint,
            'content_encoding' => 'fcm',
            'device_name' => $data['device_name'] ?? null,
        ])->save();

        return response()->json([
            'id' => $device->id,
            'platform' => $device->platform,
            'device_name' => $device->device_name,
        ], $created ? 201 : 200);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['fcm_token' => ['required', 'string', 'max:4096']]);

        $deleted = PushSubscription::query()
            ->where('user_id', $request->user()->id)
            ->where('endpoint_hash', PushSubscription::hashEndpoint('fcm:'.$data['fcm_token']))
            ->delete();

        return response()->json(['deleted' => $deleted > 0]);
    }
}
