<?php

namespace App\Services;

use App\Models\LoginHistory;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NewDeviceSignIn;
use App\Notifications\WelcomeNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The one place that knows how a person becomes signed in. Every entry point
 * (password, one-time code, magic link, SMS, social) funnels through here so
 * lockouts, history and session hardening behave identically.
 */
class AuthenticationService
{
    public function __construct(
        protected DeviceService $devices,
    ) {}

    /* ------------------------------------------------------------------
     | Registration
     |------------------------------------------------------------------*/

    public function register(array $data, ?Request $request = null): User
    {
        return DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'first_name'       => $data['first_name'],
                'last_name'        => $data['last_name'] ?? null,
                'email'            => strtolower($data['email']),
                'phone'            => $data['phone'] ?? null,
                'password'         => isset($data['password']) ? $data['password'] : null,
                'password_changed_at' => isset($data['password']) ? now() : null,
                'company'          => $data['company'] ?? null,
                'job_title'        => $data['job_title'] ?? null,
                'country_code'     => $data['country_code'] ?? null,
                'timezone'         => $data['timezone'] ?? 'UTC',
                'locale'           => $data['locale'] ?? app()->getLocale(),
                'currency'         => $data['currency'] ?? config('nexora.billing.default_currency'),
                'marketing_opt_in' => (bool) ($data['marketing_opt_in'] ?? false),
                'status'           => 'pending',
                'trial_ends_at'    => now()->addDays(config('nexora.billing.trial_days')),
                'notification_preferences' => $this->defaultNotificationPreferences(),
            ]);

            $defaultRole = Role::where('is_default', true)->first() ?? Role::where('slug', 'member')->first();
            if ($defaultRole) {
                $user->assignRole($defaultRole);
            }

            $user->notify(new WelcomeNotification);

            if ($request) {
                $this->recordAttempt($request, 'password', true, $user);
            }

            return $user->fresh();
        });
    }

    /* ------------------------------------------------------------------
     | Password sign-in
     |------------------------------------------------------------------*/

    public function attemptPasswordLogin(Request $request, string $email, string $password, bool $remember = false): User
    {
        $user = User::where('email', strtolower($email))->first();

        $this->guardAgainstLockout($request, $user, $email);

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            $this->registerFailure($request, $user, $email, 'invalid_credentials');

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $this->guardAccountState($request, $user);

        Auth::login($user, $remember);
        $this->completeLogin($request, $user, 'password');

        return $user;
    }

    /** Used by the code, magic-link and social flows where credentials are already proven. */
    public function loginVerifiedUser(Request $request, User $user, string $method, bool $remember = false): User
    {
        $this->guardAccountState($request, $user);

        Auth::login($user, $remember);
        $this->completeLogin($request, $user, $method);

        return $user;
    }

    /* ------------------------------------------------------------------
     | Shared post-login work
     |------------------------------------------------------------------*/

    protected function completeLogin(Request $request, User $user, string $method): void
    {
        $request->session()->regenerate();

        $isNewDevice = ! $this->devices->isRecognised($request, $user);

        $user->forceFill([
            'last_login_at'         => now(),
            'last_login_ip'         => $request->ip(),
            'login_count'           => $user->login_count + 1,
            'failed_login_attempts' => 0,
            'locked_until'          => null,
            'status'                => $user->status === 'pending' && $user->hasVerifiedEmail() ? 'active' : $user->status,
        ])->save();

        $this->recordAttempt($request, $method, true, $user);

        // Second factor is required again for every new session.
        $request->session()->put('two_factor_confirmed', ! $user->usesTwoFactor() || $this->devices->isTrusted($request, $user));
        $request->session()->put('last_activity_at', now());
        $request->session()->put('login_method', $method);

        if ($isNewDevice && $user->login_count > 1) {
            $user->notify(new NewDeviceSignIn($this->devices->describe($request), $request->ip()));
        }

        $this->devices->remember($request, $user);
    }

    /* ------------------------------------------------------------------
     | Lockout handling
     |------------------------------------------------------------------*/

    protected function guardAgainstLockout(Request $request, ?User $user, string $email): void
    {
        if ($user && $user->isLocked()) {
            $minutes = (int) ceil(now()->diffInMinutes($user->locked_until, false));

            $this->recordAttempt($request, 'password', false, $user, 'locked_out', $email);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['minutes' => max(1, $minutes)]),
            ]);
        }
    }

    protected function registerFailure(Request $request, ?User $user, string $email, string $reason): void
    {
        if ($user) {
            $attempts = $user->failed_login_attempts + 1;
            $max = (int) config('nexora.auth.max_attempts');

            $user->forceFill([
                'failed_login_attempts' => $attempts,
                'locked_until'          => $attempts >= $max
                    ? now()->addMinutes(config('nexora.auth.lockout_minutes'))
                    : null,
            ])->save();
        }

        $this->recordAttempt($request, 'password', false, $user, $reason, $email);
    }

    protected function guardAccountState(Request $request, User $user): void
    {
        if ($user->isSuspended()) {
            $this->recordAttempt($request, 'password', false, $user, 'suspended');

            throw ValidationException::withMessages([
                'email' => __('auth.account_suspended', ['reason' => $user->suspension_reason ?: __('auth.contact_support')]),
            ]);
        }

        if ($user->trashed()) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
    }

    /* ------------------------------------------------------------------
     | Sign out
     |------------------------------------------------------------------*/

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            LoginHistory::create([
                'user_id'    => $user->id,
                'email'      => $user->email,
                'method'     => 'logout',
                'successful' => true,
                'ip_address' => $request->ip(),
            ] + $this->devices->fingerprint($request));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function recordAttempt(
        Request $request,
        string $method,
        bool $successful,
        ?User $user = null,
        ?string $reason = null,
        ?string $email = null,
    ): void {
        LoginHistory::create([
            'user_id'        => $user?->id,
            'email'          => $email ?? $user?->email,
            'method'         => $method,
            'successful'     => $successful,
            'failure_reason' => $reason,
            'ip_address'     => $request->ip(),
        ] + $this->devices->fingerprint($request));
    }

    protected function defaultNotificationPreferences(): array
    {
        return [
            'product_updates'  => true,
            'weekly_digest'    => true,
            'metric_alerts'    => true,
            'billing_receipts' => true,
            'security_alerts'  => true,
            'marketing'        => false,
        ];
    }
}
