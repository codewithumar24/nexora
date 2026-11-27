<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthenticationService;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function __construct(protected AuthenticationService $auth) {}

    public function show(Request $request)
    {
        return view('auth.login', [
            'methods' => config('nexora.auth.methods'),
            'intended' => $request->query('redirect'),
        ]);
    }

    public function store(LoginRequest $request)
    {
        $user = $this->auth->attemptPasswordLogin(
            $request,
            $request->string('email'),
            $request->string('password'),
            $request->boolean('remember'),
        );

        if ($user->usesTwoFactor() && ! $request->session()->get('two_factor_confirmed')) {
            return redirect()->route('two-factor.challenge');
        }

        return redirect()->intended($this->home($user));
    }

    public function destroy(Request $request)
    {
        $this->auth->logout($request);

        return redirect()->route('home')->with('success', __('auth.signed_out'));
    }

    protected function home($user): string
    {
        return $user->isAdmin() ? route('admin.dashboard') : route('account.dashboard');
    }
}
