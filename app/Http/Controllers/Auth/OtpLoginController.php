<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthenticationService;
use App\Services\VerificationCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Sign in with a six-digit code delivered by email or SMS. No password needed.
 */
class OtpLoginController extends Controller
{
    public function __construct(
        protected VerificationCodeService $codes,
        protected AuthenticationService $auth,
    ) {}

    public function show()
    {
        return view('auth.otp.request');
    }

    public function send(Request $request)
    {
        $data = $request->validate([
            'channel'    => ['required', 'in:email,sms'],
            'identifier' => ['required', 'string', 'max:120'],
        ]);

        $this->throttle($request, $data['identifier']);

        $user = $data['channel'] === 'email'
            ? User::where('email', strtolower($data['identifier']))->first()
            : User::where('phone', $data['identifier'])->first();

        // Answer identically whether or not the account exists.
        if ($user && ! $user->isSuspended()) {
            $this->codes->issueCode($data['identifier'], $data['channel'], 'login', $user, $request);
        }

        $request->session()->put('otp.identifier', $data['identifier']);
        $request->session()->put('otp.channel', $data['channel']);

        return redirect()->route('login.otp.verify')->with('success', __('auth.code_sent', [
            'target' => $data['channel'] === 'email' ? mask_email($data['identifier']) : mask_phone($data['identifier']),
        ]));
    }

    public function verifyForm(Request $request)
    {
        abort_unless($request->session()->has('otp.identifier'), 419);

        return view('auth.otp.verify', [
            'identifier' => $request->session()->get('otp.identifier'),
            'channel'    => $request->session()->get('otp.channel'),
        ]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $identifier = $request->session()->get('otp.identifier');
        abort_unless($identifier, 419);

        $code = $this->codes->verifyCode($identifier, 'login', $request->input('code'));
        $user = $code->user ?? User::where('email', $identifier)->orWhere('phone', $identifier)->firstOrFail();

        // Proving control of the channel also verifies it.
        if ($code->channel === 'email' && ! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now(), 'status' => 'active'])->save();
        }
        if ($code->channel === 'sms' && ! $user->hasVerifiedPhone()) {
            $user->forceFill(['phone_verified_at' => now()])->save();
        }

        $this->auth->loginVerifiedUser($request, $user, $code->channel === 'sms' ? 'sms' : 'otp');
        $request->session()->forget(['otp.identifier', 'otp.channel']);

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('account.dashboard'));
    }

    public function resend(Request $request)
    {
        $identifier = $request->session()->get('otp.identifier');
        $channel = $request->session()->get('otp.channel', 'email');
        abort_unless($identifier, 419);

        $this->throttle($request, $identifier, 3);

        $user = User::where('email', $identifier)->orWhere('phone', $identifier)->first();

        if ($user) {
            $this->codes->issueCode($identifier, $channel, 'login', $user, $request);
        }

        return back()->with('success', __('auth.code_resent'));
    }

    protected function throttle(Request $request, string $identifier, int $max = 5): void
    {
        $key = 'otp:'.sha1($identifier.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, $max)) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.throttle', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]),
            ]);
        }

        RateLimiter::hit($key, 900);
    }
}
