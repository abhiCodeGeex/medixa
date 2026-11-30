<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Medixa\PushSubscriptionController as WebPushSubscriptionController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Web Push subscriptions for token clients - same format and upsert as the website. */
class PushSubscriptionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = WebPushSubscriptionController::validated($request);
        $data['device_name'] ??= $request->user()->currentAccessToken()->name ?? null;

        $subscription = WebPushSubscriptionController::upsert($request->user(), $data, $request);

        return response()->json([
            'data' => WebPushSubscriptionController::present($subscription),
            'vapid_public_key' => config('medixa.push.public_key'),
        ], $subscription->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'url', 'max:2048']]);

        return response()->json(['deleted' => WebPushSubscriptionController::remove($request->user(), $data['endpoint'])]);
    }
}
