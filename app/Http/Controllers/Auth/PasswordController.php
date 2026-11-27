<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordController extends Controller
{
    public function requestForm()
    {
        return view('auth.passwords.request');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        $status = Password::sendResetLink($request->only('email'));

        // Never reveal whether an address is registered.
        return back()->with('success', __('auth.reset_link_sent'));
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.passwords.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(10)->letters()->numbers()->symbols()->uncompromised()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password'              => Hash::make($password),
                    'password_changed_at'   => now(),
                    'must_change_password'  => false,
                    'failed_login_attempts' => 0,
                    'locked_until'          => null,
                    'remember_token'        => Str::random(60),
                ])->save();

                $user->notify(new PasswordChanged(request()->ip()));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __('auth.password_reset'))
            : back()->withErrors(['email' => __($status)]);
    }

    /** Shown when an admin has flagged the account with must_change_password. */
    public function forcedForm()
    {
        return view('auth.passwords.forced');
    }

    public function forcedUpdate(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'confirmed', 'different:current_password', PasswordRule::min(10)->letters()->numbers()->symbols()],
        ]);

        $request->user()->forceFill([
            'password'             => Hash::make($request->input('password')),
            'password_changed_at'  => now(),
            'must_change_password' => false,
        ])->save();

        $request->user()->notify(new PasswordChanged($request->ip()));

        return redirect()->route('account.dashboard')->with('success', __('auth.password_updated'));
    }
}
