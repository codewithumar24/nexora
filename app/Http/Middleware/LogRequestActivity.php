<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records mutating requests from signed-in users so the admin console has a
 * dependable activity stream. Read requests and asset traffic are ignored.
 */
class LogRequestActivity
{
    protected array $ignoredPaths = ['up', 'livewire/*', 'build/*', 'storage/*', 'api/heartbeat'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldLog($request, $response)) {
            return $response;
        }

        ActivityLog::create([
            'user_id'         => $request->user()->id,
            'organization_id' => $request->user()->current_organization_id,
            'action'          => strtolower($request->method()).'.'.trim($request->path(), '/'),
            'description'     => $this->describe($request),
            'ip_address'      => $request->ip(),
            'url'             => $request->fullUrl(),
            'method'          => $request->method(),
            'properties'      => [
                'status' => $response->getStatusCode(),
                'agent'  => substr((string) $request->userAgent(), 0, 255),
            ],
        ]);

        return $response;
    }

    protected function shouldLog(Request $request, Response $response): bool
    {
        return $request->user()
            && ! $request->isMethod('GET')
            && ! $request->is($this->ignoredPaths)
            && $response->getStatusCode() < 400;
    }

    protected function describe(Request $request): string
    {
        $verb = match ($request->method()) {
            'POST'   => 'Created or submitted',
            'PUT', 'PATCH' => 'Updated',
            'DELETE' => 'Deleted',
            default  => 'Requested',
        };

        return trim("{$verb} ".str_replace('/', ' › ', trim($request->path(), '/')));
    }
}
