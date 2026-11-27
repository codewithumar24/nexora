<?php

namespace App\Services;

use App\Models\Role;
use App\Models\SocialAccount;
use App\Models\User;
use App\Notifications\WelcomeNotification;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Contracts\User as SocialiteUser;

/**
 * Links a Google / GitHub / LinkedIn identity to a Nexora account, creating one
 * on first sign-in. An existing account with a matching verified email is
 * linked rather than duplicated.
 */
class SocialAuthService
{
    public const PROVIDERS = ['google', 'github', 'linkedin-openid'];

    public function resolve(string $provider, SocialiteUser $social): User
    {
        return DB::transaction(function () use ($provider, $social) {
            $existing = SocialAccount::where('provider', $provider)
                ->where('provider_id', $social->getId())
                ->first();

            if ($existing) {
                $this->refreshTokens($existing, $social);

                return $existing->user;
            }

            $email = strtolower((string) $social->getEmail());
            $user = $email ? User::where('email', $email)->first() : null;

            if (! $user) {
                $user = $this->createFromSocial($provider, $social, $email);
            }

            SocialAccount::create([
                'user_id'           => $user->id,
                'provider'          => $provider,
                'provider_id'       => $social->getId(),
                'provider_email'    => $email ?: null,
                'provider_nickname' => $social->getNickname(),
                'provider_avatar'   => $social->getAvatar(),
                'access_token'      => $social->token ?? null,
                'refresh_token'     => $social->refreshToken ?? null,
                'token_expires_at'  => isset($social->expiresIn) ? now()->addSeconds($social->expiresIn) : null,
            ]);

            return $user->fresh();
        });
    }

    protected function createFromSocial(string $provider, SocialiteUser $social, string $email): User
    {
        $parts = preg_split('/\s+/', trim((string) $social->getName())) ?: [];

        $user = User::create([
            'first_name'        => $parts[0] ?? ($social->getNickname() ?: 'Nexora'),
            'last_name'         => count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : null,
            'email'             => $email ?: $provider.'-'.$social->getId().'@placeholder.nexora.io',
            'avatar_path'       => $social->getAvatar(),
            'email_verified_at' => $email ? now() : null,
            'status'            => $email ? 'active' : 'pending',
            'locale'            => app()->getLocale(),
            'trial_ends_at'     => now()->addDays(config('nexora.billing.trial_days')),
        ]);

        if ($role = Role::where('is_default', true)->first()) {
            $user->assignRole($role);
        }

        $user->notify(new WelcomeNotification);

        return $user;
    }

    protected function refreshTokens(SocialAccount $account, SocialiteUser $social): void
    {
        $account->forceFill([
            'access_token'     => $social->token ?? $account->access_token,
            'refresh_token'    => $social->refreshToken ?? $account->refresh_token,
            'provider_avatar'  => $social->getAvatar() ?: $account->provider_avatar,
            'token_expires_at' => isset($social->expiresIn) ? now()->addSeconds($social->expiresIn) : $account->token_expires_at,
        ])->save();
    }

    public function label(string $provider): string
    {
        return match ($provider) {
            'google'          => 'Google',
            'github'          => 'GitHub',
            'linkedin-openid' => 'LinkedIn',
            default           => ucfirst($provider),
        };
    }
}
