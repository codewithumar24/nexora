<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('permission:invoices.view')
 *        ->middleware('permission:invoices.view|invoices.export')  — any of them
 *        ->middleware('permission:users.view&users.update')        — all of them
 */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $allowed = str_contains($permissions, '&')
            ? $user->hasAllPermissions(explode('&', $permissions))
            : collect(explode('|', $permissions))->contains(fn ($p) => $user->can(trim($p)));

        if (! $allowed) {
            ActivityLog::create([
                'user_id'     => $user->id,
                'action'      => 'permission.denied',
                'description' => "Blocked from {$request->path()} (needs {$permissions})",
                'ip_address'  => $request->ip(),
                'url'         => $request->fullUrl(),
                'method'      => $request->method(),
            ]);

            abort(403, __('auth.permission_required'));
        }

        return $next($request);
    }
}
