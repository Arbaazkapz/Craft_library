<?php

namespace App;

use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

class Learner
{
    public function handle($request, $next)
    {
        abort_unless($request->user()->role === 'learner' && ! $request->user()->deletion_requested_at && $request->bearerToken(), 403);

        $u = $request->user();
        $token = $u->currentAccessToken();
        $fresh = $u->fresh();
        abort_unless($fresh?->email_verified_at && ! $fresh->deletion_requested_at && $token instanceof PersonalAccessToken && $u->tokens()->whereKey($token->id)->where('token', hash('sha256', Str::after($request->bearerToken(), '|')))->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists(), 401);

        return $next($request);
    }
}
