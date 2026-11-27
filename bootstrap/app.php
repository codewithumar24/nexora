<?php

use App\Http\Middleware\AuthenticateApiToken;
use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\EnsureTwoFactorIsConfirmed;
use App\Http\Middleware\HandleLocale;
use App\Http\Middleware\LogRequestActivity;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RequireAuthentication;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\RequireSubscription;
use App\Http\Middleware\VerifyFeatureFlag;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::middleware('web')
                ->prefix('account')
                ->name('account.')
                ->group(base_path('routes/account.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            HandleLocale::class,
            LogRequestActivity::class,
        ]);

        $middleware->alias([
            'auth.custom'  => RequireAuthentication::class,
            'guest.custom' => RedirectIfAuthenticated::class,
            'role'         => RequireRole::class,
            'permission'   => RequirePermission::class,
            'active'       => EnsureAccountIsActive::class,
            'twofactor'    => EnsureTwoFactorIsConfirmed::class,
            'subscribed'   => RequireSubscription::class,
            'feature'      => VerifyFeatureFlag::class,
            'api.token'    => AuthenticateApiToken::class,
        ]);

        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->expectsJson() && $e instanceof Symfony\Component\HttpKernel\Exception\HttpException) {
                return response()->json([
                    'message' => $e->getMessage() ?: __('Request could not be completed.'),
                ], $e->getStatusCode());
            }

            return null;
        });
    })
    ->withSchedule(function (Schedule $schedule) {
        (require base_path('routes/schedule.php'))($schedule);
    })
    ->create();
