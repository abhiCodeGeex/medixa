<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ShortUrl;
use App\Services\ShortUrlService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShortUrlController extends Controller
{
    public function store(Request $request, ShortUrlService $service): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'external_id' => ['nullable', 'string', 'max:191'],
        ]);

        /** @var Client $client */
        $client = $request->attributes->get('client');

        [$link, $created] = $service->shorten($client, $validated['url'], $validated['external_id'] ?? null);

        return response()->json(['data' => $this->present($link)], $created ? 201 : 200);
    }

    public function show(Request $request, string $code, ShortUrlService $service): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $link = $client->shortUrls()->where('code', $service->normalize($code))->first();

        abort_unless($link, 404, 'Short URL not found.');

        return response()->json(['data' => $this->present($link)]);
    }

    /** @return array<string, mixed> */
    protected function present(ShortUrl $link): array
    {
        return [
            'code' => $link->code,
            'short_url' => $link->shortUrl(),
            'long_url' => $link->long_url,
            'external_id' => $link->external_id,
            'is_active' => $link->is_active,
            'created_at' => $link->created_at?->toIso8601String(),
        ];
    }
}
