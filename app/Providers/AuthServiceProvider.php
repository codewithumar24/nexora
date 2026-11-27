<?php

namespace App\Providers;

use App\Models\Organization;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Policies\OrganizationPolicy;
use App\Policies\PostPolicy;
use App\Policies\ReportPolicy;
use App\Policies\UserPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class         => UserPolicy::class,
        Organization::class => OrganizationPolicy::class,
        Post::class         => PostPolicy::class,
        Report::class       => ReportPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // A super admin passes every check without listing them all.
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);

        // Branded auth emails instead of the framework defaults.
        VerifyEmail::toMailUsing(function (User $user, string $url) {
            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject(__('mail.verify_subject', ['app' => config('nexora.brand.name')]))
                ->greeting(__('mail.hello', ['name' => $user->first_name]))
                ->line(__('mail.verify_body'))
                ->action(__('mail.verify_cta'), $url)
                ->line(__('mail.verify_footer'));
        });

        ResetPassword::toMailUsing(function (User $user, string $token) {
            $url = route('password.reset', ['token' => $token, 'email' => $user->email]);

            return (new \Illuminate\Notifications\Messages\MailMessage)
                ->subject(__('mail.reset_subject'))
                ->greeting(__('mail.hello', ['name' => $user->first_name]))
                ->line(__('mail.reset_body'))
                ->action(__('mail.reset_cta'), $url)
                ->line(__('mail.reset_expiry', ['count' => config('auth.passwords.users.expire')]))
                ->line(__('mail.code_ignore'));
        });
    }
}
