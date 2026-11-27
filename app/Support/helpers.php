<?php

use App\Models\FeatureFlag;
use App\Models\Setting;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /** Read a platform setting managed from the admin console. */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('feature')) {
    /** Check a feature flag for the current (or given) user. */
    function feature(string $key, $user = null): bool
    {
        $flag = FeatureFlag::cached()->get($key);

        return $flag ? $flag->isEnabledFor($user ?? auth()->user()) : false;
    }
}

if (! function_exists('currency_format')) {
    /** Format an amount in the caller's currency, converting from USD. */
    function currency_format(float $amount, ?string $code = null, bool $convert = false): string
    {
        $code = strtoupper($code ?? session('currency', config('nexora.billing.default_currency')));
        $meta = config("nexora.currencies.{$code}") ?? config('nexora.currencies.USD');

        if ($convert) {
            $amount *= $meta['rate'];
        }

        return $meta['symbol'].number_format($amount, $meta['decimals']);
    }
}

if (! function_exists('compact_number')) {
    /** 18492 → "18.5K". Used all over the dashboard. */
    function compact_number(float $value, int $precision = 1): string
    {
        $abs = abs($value);

        return match (true) {
            $abs >= 1_000_000_000 => round($value / 1_000_000_000, $precision).'B',
            $abs >= 1_000_000     => round($value / 1_000_000, $precision).'M',
            $abs >= 1_000         => round($value / 1_000, $precision).'K',
            default               => (string) round($value, $precision),
        };
    }
}

if (! function_exists('percent_change')) {
    function percent_change(float $current, float $previous, int $precision = 1): float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / abs($previous)) * 100, $precision);
    }
}

if (! function_exists('range_to_dates')) {
    /** Turn "7d" / "30d" / "90d" / "1y" / "mtd" / "qtd" into a [from, to] pair. */
    function range_to_dates(string $range): array
    {
        $to = Carbon::today();

        $from = match ($range) {
            '7d'    => $to->copy()->subDays(6),
            '30d'   => $to->copy()->subDays(29),
            '90d'   => $to->copy()->subDays(89),
            '6m'    => $to->copy()->subMonthsNoOverflow(6),
            '1y'    => $to->copy()->subYear()->addDay(),
            'mtd'   => $to->copy()->startOfMonth(),
            'qtd'   => $to->copy()->firstOfQuarter(),
            'ytd'   => $to->copy()->startOfYear(),
            default => $to->copy()->subDays(29),
        };

        return [$from, $to];
    }
}

if (! function_exists('locale_direction')) {
    function locale_direction(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return config("nexora.locales.{$locale}.dir", 'ltr');
    }
}

if (! function_exists('is_rtl')) {
    function is_rtl(?string $locale = null): bool
    {
        return locale_direction($locale) === 'rtl';
    }
}

if (! function_exists('active_class')) {
    /** Mark a nav item active when the current route matches any given pattern. */
    function active_class(array|string $patterns, string $class = 'is-current', string $fallback = ''): string
    {
        foreach ((array) $patterns as $pattern) {
            if (request()->routeIs($pattern) || request()->is(trim($pattern, '.*'))) {
                return $class;
            }
        }

        return $fallback;
    }
}

if (! function_exists('initials_of')) {
    function initials_of(?string $name): string
    {
        return collect(explode(' ', trim((string) $name)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }
}

if (! function_exists('mask_email')) {
    function mask_email(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
        $visible = mb_substr($name, 0, min(2, mb_strlen($name)));

        return $visible.str_repeat('•', max(3, mb_strlen($name) - 2)).'@'.$domain;
    }
}

if (! function_exists('mask_phone')) {
    function mask_phone(string $phone): string
    {
        return str_repeat('•', max(0, mb_strlen($phone) - 4)).mb_substr($phone, -4);
    }
}

if (! function_exists('media_url')) {
    /**
     * Resolve a stored media path to a URL.
     *
     * Handles three cases: an absolute URL from a social provider, a demo
     * asset shipped under public/assets, and a genuine upload on the public
     * disk. Falls back to the supplied placeholder when nothing is set.
     */
    function media_url(?string $path, string $fallback): string
    {
        if (! $path) {
            return asset($fallback);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'assets/')) {
            return asset($path);
        }

        return asset('storage/'.$path);
    }
}
