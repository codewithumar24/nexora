<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthenticationService;
use App\Services\VerificationCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Passwordless sign-in by clicking a signed, single-use link in an email. */
class MagicLinkController extends Controller
{
    public function __construct(
        protected VerificationCodeService $codes,
        protected AuthenticationService $auth,
    ) {}

    public function show()
    {
        return view('auth.magic.request');
    }

    public function send(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $key = 'magic:'.sha1($request->input('email').$request->ip());

        if (! RateLimiter::tooManyAttempts($key, 3)) {
            RateLimiter::hit($key, 900);

            $user = User::where('email', strtolower($request->input('email')))->first();

            if ($user && ! $user->isSuspended()) {
                $this->codes->issueMagicLink($user, $request, $request->input('redirect'));
            }
        }

        return back()->with('success', __('auth.magic_link_sent'));
    }

    public function consume(Request $request)
    {
        abort_unless($request->hasValidSignature(), 401, __('auth.magic_link_invalid'));

        $user = $this->codes->consumeMagicLink($request->query('token'), $request->query('email'));

        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now(), 'status' => 'active'])->save();
        }

        $this->auth->loginVerifiedUser($request, $user, 'magic_link');

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('account.dashboard'))
            ->with('success', __('auth.signed_in'));
    }
}
