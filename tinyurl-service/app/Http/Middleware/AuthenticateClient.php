<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API requests carry the client's key as a Bearer token. */
class AuthenticateClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = Client::findByApiKey((string) $request->bearerToken());

        if (! $client) {
            return response()->json(['message' => 'Invalid or missing API key.'], 401);
        }

        $request->attributes->set('client', $client);

        return $next($request);
    }
}
