<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Services\DeviceService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SecurityController extends Controller
{
    public function __construct(protected DeviceService $devices) {}

    public function index(Request $request)
    {
        $user = $request->user();

        return view('account.security.index', [
            'user'      => $user,
            'history'   => $user->loginHistories()->limit(20)->get(),
            'devices'   => $user->trustedDevices()->orderByDesc('last_used_at')->get(),
            'social'    => $user->socialAccounts,
            'tokens'    => $user->apiTokens()->whereNull('revoked_at')->latest()->get(),
            'sessions'  => $this->activeSessions($user->id),
        ]);
    }

    public function forgetDevice(Request $request, int $device)
    {
        $request->user()->trustedDevices()->whereKey($device)->delete();

        return back()->with('success', __('account.device_removed'));
    }

    public function createToken(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:60'],
            'abilities'   => ['array'],
            'abilities.*' => ['string', 'max:60'],
            'expires_in'  => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $plain = 'nx_'.Str::random(48);

        $token = ApiToken::create([
            'user_id'    => $request->user()->id,
            'name'       => $data['name'],
            'token_hash' => hash('sha256', $plain),
            'prefix'     => substr($plain, 0, 11),
            'abilities'  => $data['abilities'] ?? ['metrics.read'],
            'expires_at' => isset($data['expires_in']) ? now()->addDays($data['expires_in']) : null,
        ]);

        // Shown once, then never again.
        return back()->with('new_token', $plain)->with('success', __('account.token_created', ['name' => $token->name]));
    }

    public function revokeToken(Request $request, ApiToken $token)
    {
        abort_unless($token->user_id === $request->user()->id, 403);

        $token->forceFill(['revoked_at' => now()])->save();

        return back()->with('success', __('account.token_revoked'));
    }

    public function signOutOtherSessions(Request $request)
    {
        $request->validate(['current_password' => ['required', 'current_password']]);

        \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        return back()->with('success', __('account.other_sessions_ended'));
    }

    protected function activeSessions(int $userId)
    {
        return \Illuminate\Support\Facades\DB::table('sessions')
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->limit(10)
            ->get()
            ->map(fn ($s) => (object) [
                'id'         => $s->id,
                'ip_address' => $s->ip_address,
                'agent'      => $s->user_agent,
                'last_active'=> \Illuminate\Support\Carbon::createFromTimestamp($s->last_activity),
                'is_current' => $s->id === session()->getId(),
            ]);
    }
}
