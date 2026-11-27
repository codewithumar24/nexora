<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks access until the pending second-factor challenge has been cleared for
 * this session. Applied to everything behind the sign-in wall.
 */
class EnsureTwoFactorIsConfirmed
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->usesTwoFactor() && ! $request->session()->get('two_factor_confirmed')) {
            if (! $request->routeIs('two-factor.*', 'logout')) {
                return redirect()->route('two-factor.challenge');
            }
        }

        return $next($request);
    }
}
