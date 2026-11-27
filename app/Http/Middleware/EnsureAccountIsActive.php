<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($user->isSuspended()) {
            $reason = $user->suspension_reason;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => __('auth.account_suspended', ['reason' => $reason ?: __('auth.contact_support')]),
            ]);
        }

        if ($user->status === 'pending' && ! $user->hasVerifiedEmail()) {
            if (! $request->routeIs('verification.*', 'logout')) {
                return redirect()->route('verification.notice');
            }
        }

        return $next($request);
    }
}
