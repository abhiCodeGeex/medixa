<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Medixa\AlertResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The user's alerts inbox (database notifications), newest first. */
class AlertController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $alerts = $user->notifications()
            ->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->paginate(min(100, max(1, $request->integer('per_page', 30))));

        return AlertResource::collection($alerts)->additional([
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $alert = $request->user()->notifications()->whereKey($id)->first();
        abort_if(! $alert, 404, 'Alert not found.');

        $alert->markAsRead();

        return response()->json(['data' => (new AlertResource($alert))->resolve($request)]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['unread_count' => 0]);
    }
}
