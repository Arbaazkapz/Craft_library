<?php

namespace App;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RequestContext
{
    public function handle($request, $next)
    {
        $id = (string) Str::uuid();
        Log::withContext(['request_id' => $id]);
        $started = hrtime(true);
        $response = $next($request);
        // The host asks every few seconds whether the server is live. Record that only when it fails.
        if (! $request->is('api/v1/health/live') || ! $response->isSuccessful()) {
            Log::info('request.completed', ['route' => $request->route()?->uri(), 'status' => $response->getStatusCode(), 'ms' => (int) ((hrtime(true) - $started) / 1000000)]);
        }
        $response->headers->set('X-Request-ID', $id);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', $request->is('account/*', 'photos/*') ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'DENY');
        if ($request->isSecure() && app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->bearerToken() || $request->is('studio*', 'inspect*', 'photos*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
