<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\VerificationCodeService;
use Illuminate\Http\Request;

class PhoneVerificationController extends Controller
{
    public function __construct(protected VerificationCodeService $codes) {}

    public function send(Request $request)
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:32']]);

        $this->codes->issueCode($data['phone'], 'sms', 'phone_change', $request->user(), $request);

        $request->session()->put('phone.pending', $data['phone']);

        return back()->with('success', __('auth.code_sent', ['target' => mask_phone($data['phone'])]));
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        $phone = $request->session()->get('phone.pending');
        abort_unless($phone, 419);

        $this->codes->verifyCode($phone, 'phone_change', $request->input('code'));

        $request->user()->forceFill([
            'phone'             => $phone,
            'phone_verified_at' => now(),
        ])->save();

        $request->session()->forget('phone.pending');

        return back()->with('success', __('auth.phone_verified'));
    }
}
