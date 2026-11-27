<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Custom replacement for the framework's `auth` middleware. Also enforces the
 * idle-session timeout and the "you must change your password" flow.
 */
class RequireAuthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('auth.unauthenticated')], 401);
            }

            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('login')->with('status', __('auth.please_sign_in'));
        }

        $user = Auth::user();

        // Idle timeout — measured independently of the session cookie lifetime.
        $idleLimit = (int) config('nexora.auth.session_idle_minutes');
        $lastSeen = $request->session()->get('last_activity_at');

        if ($idleLimit > 0 && $lastSeen && now()->diffInMinutes($lastSeen) > $idleLimit) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('auth.session_expired'));
        }

        $request->session()->put('last_activity_at', now());

        // Force a password reset when an admin has flagged the account.
        if ($user->must_change_password && ! $request->routeIs('password.forced', 'password.forced.update', 'logout')) {
            return redirect()->route('password.forced');
        }

        return $next($request);
    }
}
