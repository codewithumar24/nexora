<?php

namespace App\Providers;

use App\Models\Announcement;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading($this->app->isLocal());
        Model::unguard(false);

        Schema::defaultStringLength(191);
        Paginator::useTailwind();

        if (config('nexora.security.force_https')) {
            URL::forceScheme('https');
        }

        $this->registerBladeDirectives();
    }

    /**
     * Authorisation directives that read the custom RBAC layer rather than
     * Laravel's gate, so templates stay declarative.
     */
    protected function registerBladeDirectives(): void
    {
        Blade::if('role', fn (string ...$roles) => auth()->check() && auth()->user()->hasAnyRole($roles));

        Blade::if('permission', fn (string $permission) => auth()->check() && auth()->user()->can($permission));

        Blade::if('anypermission', fn (string ...$permissions) => auth()->check() && auth()->user()->hasAnyPermission($permissions));

        Blade::if('feature', fn (string $flag) => feature($flag));

        Blade::if('admin', fn () => auth()->check() && auth()->user()->isAdmin());

        Blade::if('subscribed', fn (?string $plan = null) => auth()->check()
            && ($plan
                ? auth()->user()->activeSubscription()?->plan?->slug === $plan
                : auth()->user()->isSubscribed()));

        // @money(1499.00) → $1,499.00 in the visitor's currency
        Blade::directive('money', fn ($expression) => "<?php echo currency_format({$expression}); ?>");

        // @compact(18492) → 18.5K
        Blade::directive('compactnum', fn ($expression) => "<?php echo compact_number({$expression}); ?>");

        // @setting('site_name', 'NEXORA')
        Blade::directive('setting', fn ($expression) => "<?php echo e(setting({$expression})); ?>");
    }
}
