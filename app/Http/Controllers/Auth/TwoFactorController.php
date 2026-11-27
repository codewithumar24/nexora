<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\DeviceService;
use App\Services\TwoFactorService;
use App\Services\VerificationCodeService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(
        protected TwoFactorService $twoFactor,
        protected VerificationCodeService $codes,
        protected DeviceService $devices,
    ) {}

    /* ---------------- Challenge at sign-in ---------------- */

    public function challenge(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->usesTwoFactor(), 404);

        if ($user->two_factor_channel !== 'totp') {
            $this->issueChannelCode($request);
        }

        return view('auth.two-factor.challenge', ['channel' => $user->two_factor_channel]);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:16']]);

        $user = $request->user();
        $code = trim($request->input('code'));
        $passed = false;

        if ($user->two_factor_channel === 'totp') {
            $passed = $this->twoFactor->verify($user->two_factor_secret, $code);
        } else {
            try {
                $this->codes->verifyCode($this->identifierFor($user), 'two_factor', $code);
                $passed = true;
            } catch (ValidationException) {
                $passed = false;
            }
        }

        // Recovery codes always work as a fallback.
        if (! $passed && str_contains($code, '-')) {
            $passed = $this->twoFactor->consumeRecoveryCode($user, $code);
        }

        if (! $passed) {
            throw ValidationException::withMessages(['code' => __('auth.two_factor_invalid')]);
        }

        $request->session()->put('two_factor_confirmed', true);

        if ($request->boolean('trust_device')) {
            $this->devices->trust($request, $user);
        }

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('account.dashboard'));
    }

    public function resend(Request $request)
    {
        $this->issueChannelCode($request);

        return back()->with('success', __('auth.code_resent'));
    }

    /* ---------------- Enrolment from account settings ---------------- */

    public function setup(Request $request)
    {
        $user = $request->user();
        $secret = $request->session()->get('two_factor.pending_secret') ?: $this->twoFactor->generateSecret();
        $request->session()->put('two_factor.pending_secret', $secret);

        return view('account.security.two-factor', [
            'secret' => $secret,
            'uri'    => $this->twoFactor->provisioningUri($user, $secret),
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate([
            'channel' => ['required', 'in:totp,email,sms'],
            'code'    => ['required_if:channel,totp', 'nullable', 'string', 'max:8'],
        ]);

        $user = $request->user();
        $channel = $request->input('channel');

        if ($channel === 'sms' && ! $user->phone) {
            return back()->withErrors(['channel' => __('auth.phone_required')]);
        }

        $secret = $request->session()->pull('two_factor.pending_secret') ?: $this->twoFactor->generateSecret();
        $recovery = $this->twoFactor->enable($user, $secret, (string) $request->input('code'), $channel);

        $request->session()->put('two_factor_confirmed', true);

        return redirect()->route('account.security.index')
            ->with('recovery_codes', $recovery)
            ->with('success', __('auth.two_factor_enabled'));
    }

    public function disable(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $this->twoFactor->disable($request->user());

        return back()->with('success', __('auth.two_factor_disabled'));
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        $codes = $this->twoFactor->generateRecoveryCodes();
        $request->user()->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return back()->with('recovery_codes', $codes)->with('success', __('auth.recovery_codes_regenerated'));
    }

    protected function issueChannelCode(Request $request): void
    {
        $user = $request->user();

        $this->codes->issueCode(
            $this->identifierFor($user),
            $user->two_factor_channel === 'sms' ? 'sms' : 'email',
            'two_factor',
            $user,
            $request,
        );
    }

    protected function identifierFor($user): string
    {
        return $user->two_factor_channel === 'sms' ? $user->phone : $user->email;
    }
}
