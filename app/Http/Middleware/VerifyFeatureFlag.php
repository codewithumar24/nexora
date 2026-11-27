<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('feature:ai_forecasting') */
class VerifyFeatureFlag
{
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (! feature($flag, $request->user())) {
            abort(404);
        }

        return $next($request);
    }
}
