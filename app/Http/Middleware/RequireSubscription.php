<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('subscribed')            — any paid or trialing plan
 *        ->middleware('subscribed:scale,enterprise') — specific plans only
 */
class RequireSubscription
{
    public function handle(Request $request, Closure $next, string ...$plans): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isAdmin()) {
            return $next($request);
        }

        $subscription = $user->activeSubscription();

        if (! $subscription && ! $user->onTrial()) {
            return redirect()->route('account.billing.index')
                ->with('warning', __('billing.subscription_required'));
        }

        if ($plans && $subscription && ! in_array($subscription->plan->slug, $plans, true)) {
            return redirect()->route('account.billing.plans')
                ->with('warning', __('billing.upgrade_required'));
        }

        return $next($request);
    }
}
