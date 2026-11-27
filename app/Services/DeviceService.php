<?php

namespace App\Services;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Parses the user agent and manages the "remember this device" cookie that
 * lets a browser skip the second factor for 30 days.
 */
class DeviceService
{
    protected const COOKIE = 'nx_device';

    public function fingerprint(Request $request): array
    {
        $agent = (string) $request->userAgent();

        return [
            'device_type' => $this->deviceType($agent),
            'browser'     => $this->browser($agent),
            'platform'    => $this->platform($agent),
            'user_agent'  => substr($agent, 0, 500),
        ];
    }

    public function describe(Request $request): string
    {
        $f = $this->fingerprint($request);

        return trim("{$f['browser']} on {$f['platform']} ({$f['device_type']})");
    }

    public function isRecognised(Request $request, User $user): bool
    {
        return $user->loginHistories()
            ->where('successful', true)
            ->where('ip_address', $request->ip())
            ->exists();
    }

    public function isTrusted(Request $request, User $user): bool
    {
        $token = $request->cookie(self::COOKIE);

        if (! $token) {
            return false;
        }

        $device = TrustedDevice::where('user_id', $user->id)
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at', '>', now())
            ->first();

        $device?->forceFill(['last_used_at' => now()])->save();

        return (bool) $device;
    }

    public function trust(Request $request, User $user, int $days = 30): void
    {
        $token = Str::random(64);

        TrustedDevice::create([
            'user_id'    => $user->id,
            'name'       => $this->describe($request),
            'token_hash' => hash('sha256', $token),
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($days),
        ]);

        Cookie::queue(Cookie::make(self::COOKIE, $token, $days * 24 * 60, httpOnly: true));
    }

    public function remember(Request $request, User $user): void
    {
        // Nothing to persist beyond history for untrusted sessions.
    }

    public function forget(Request $request, User $user): void
    {
        if ($token = $request->cookie(self::COOKIE)) {
            TrustedDevice::where('user_id', $user->id)
                ->where('token_hash', hash('sha256', $token))
                ->delete();
        }

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    protected function deviceType(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet/i', $agent)              => 'Tablet',
            (bool) preg_match('/Mobile|Android|iPhone/i', $agent)    => 'Mobile',
            default                                                  => 'Desktop',
        };
    }

    protected function browser(string $agent): string
    {
        return match (true) {
            str_contains($agent, 'Edg/')     => 'Edge',
            str_contains($agent, 'OPR/')     => 'Opera',
            str_contains($agent, 'Chrome/')  => 'Chrome',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Safari/')  => 'Safari',
            default                          => 'Unknown browser',
        };
    }

    protected function platform(string $agent): string
    {
        return match (true) {
            str_contains($agent, 'Windows')  => 'Windows',
            str_contains($agent, 'Mac OS')   => 'macOS',
            str_contains($agent, 'Android')  => 'Android',
            (bool) preg_match('/iPhone|iPad/', $agent) => 'iOS',
            str_contains($agent, 'Linux')    => 'Linux',
            default                          => 'Unknown platform',
        };
    }
}
