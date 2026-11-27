<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuthenticationService;
use App\Services\SocialAuthService;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

class SocialAuthController extends Controller
{
    public function __construct(
        protected SocialAuthService $social,
        protected AuthenticationService $auth,
    ) {}

    public function redirect(string $provider)
    {
        abort_unless(in_array($provider, SocialAuthService::PROVIDERS, true), 404);
        abort_unless(config('nexora.auth.methods.social'), 404);

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider)
    {
        abort_unless(in_array($provider, SocialAuthService::PROVIDERS, true), 404);

        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Throwable $e) {
            return redirect()->route('login')->withErrors([
                'email' => __('auth.social_failed', ['provider' => $this->social->label($provider)]),
            ]);
        }

        $user = $this->social->resolve($provider, $socialUser);

        if ($user->isSuspended()) {
            return redirect()->route('login')->withErrors(['email' => __('auth.account_suspended', ['reason' => $user->suspension_reason ?: ''])]);
        }

        $this->auth->loginVerifiedUser($request, $user, $provider);

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('account.dashboard'))
            ->with('success', __('auth.signed_in_with', ['provider' => $this->social->label($provider)]));
    }

    /** Disconnect a linked identity from the security settings page. */
    public function destroy(Request $request, string $provider)
    {
        $user = $request->user();

        // Refuse if it would leave the account with no way back in.
        if (! $user->password && $user->socialAccounts()->count() <= 1) {
            return back()->withErrors(['provider' => __('auth.cannot_unlink_last')]);
        }

        $user->socialAccounts()->where('provider', $provider)->delete();

        return back()->with('success', __('auth.provider_disconnected', ['provider' => $this->social->label($provider)]));
    }
}
