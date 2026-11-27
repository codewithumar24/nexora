<?php

namespace App\Services;

use App\Models\MagicLink;
use App\Models\User;
use App\Models\VerificationCode;
use App\Notifications\OneTimeCodeNotification;
use App\Notifications\MagicLinkNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Issues and checks the short-lived codes and links behind every passwordless
 * route: email code, SMS code, second factor and the "email me a link" flow.
 */
class VerificationCodeService
{
    public function __construct(protected SmsService $sms) {}

    /* ---------------- One-time codes ---------------- */

    public function issueCode(string $identifier, string $channel, string $purpose, ?User $user = null, ?Request $request = null): VerificationCode
    {
        // Only one live code per identifier + purpose. Re-requesting replaces it.
        VerificationCode::where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $plain = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $code = VerificationCode::create([
            'user_id'    => $user?->id,
            'identifier' => $identifier,
            'channel'    => $channel,
            'purpose'    => $purpose,
            'code_hash'  => hash('sha256', $plain),
            'ip_address' => $request?->ip(),
            'expires_at' => now()->addMinutes(config('nexora.auth.otp_ttl_minutes')),
        ]);

        $minutes = config('nexora.auth.otp_ttl_minutes');

        if ($channel === 'sms') {
            $this->sms->send($identifier, __('auth.sms_code_body', ['code' => $plain, 'minutes' => $minutes]), $purpose, $user);
        } elseif ($user) {
            $user->notify(new OneTimeCodeNotification($plain, $purpose, $minutes));
        } else {
            \Illuminate\Support\Facades\Notification::route('mail', $identifier)
                ->notify(new OneTimeCodeNotification($plain, $purpose, $minutes));
        }

        return $code;
    }

    public function verifyCode(string $identifier, string $purpose, string $plain): VerificationCode
    {
        $code = VerificationCode::where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->usable()
            ->latest()
            ->first();

        if (! $code) {
            throw ValidationException::withMessages(['code' => __('auth.code_expired')]);
        }

        if (! hash_equals($code->code_hash, hash('sha256', trim($plain)))) {
            $code->increment('attempts');

            if ($code->attempts >= 5) {
                $code->forceFill(['consumed_at' => now()])->save();

                throw ValidationException::withMessages(['code' => __('auth.code_attempts_exceeded')]);
            }

            throw ValidationException::withMessages(['code' => __('auth.code_invalid')]);
        }

        $code->forceFill(['consumed_at' => now()])->save();

        return $code;
    }

    /* ---------------- Magic links ---------------- */

    public function issueMagicLink(User $user, Request $request, ?string $intended = null): MagicLink
    {
        $plain = Str::random(64);

        $link = MagicLink::create([
            'user_id'      => $user->id,
            'token_hash'   => hash('sha256', $plain),
            'intended_url' => $intended,
            'ip_address'   => $request->ip(),
            'user_agent'   => substr((string) $request->userAgent(), 0, 500),
            'expires_at'   => now()->addMinutes(config('nexora.auth.magic_link_ttl_minutes')),
        ]);

        $url = URL::temporarySignedRoute(
            'login.magic.consume',
            $link->expires_at,
            ['token' => $plain, 'email' => $user->email],
        );

        $user->notify(new MagicLinkNotification($url, config('nexora.auth.magic_link_ttl_minutes')));

        return $link;
    }

    public function consumeMagicLink(string $plain, string $email): User
    {
        $link = MagicLink::where('token_hash', hash('sha256', $plain))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $link || ! hash_equals(strtolower($link->user->email), strtolower($email))) {
            throw ValidationException::withMessages(['email' => __('auth.magic_link_invalid')]);
        }

        $link->forceFill(['used_at' => now()])->save();

        return $link->user;
    }
}
