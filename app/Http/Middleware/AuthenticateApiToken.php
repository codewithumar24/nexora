<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/** Bearer-token auth for the public API, with a per-token rate limit. */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (! $bearer) {
            return response()->json(['message' => 'Missing API token.'], 401);
        }

        $token = ApiToken::with('user')->where('token_hash', hash('sha256', $bearer))->first();

        if (! $token || ! $token->isActive()) {
            return response()->json(['message' => 'This API token is not valid.'], 401);
        }

        if (! $token->user || $token->user->isSuspended()) {
            return response()->json(['message' => 'The account for this token is not active.'], 403);
        }

        $key = 'api-token:'.$token->id;

        if (RateLimiter::tooManyAttempts($key, $token->rate_limit)) {
            return response()->json([
                'message'     => 'Rate limit exceeded.',
                'retry_after' => RateLimiter::availableIn($key),
            ], 429);
        }

        RateLimiter::hit($key, 3600);

        $token->forceFill(['last_used_at' => now()])->increment('call_count');
        auth()->setUser($token->user);
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
