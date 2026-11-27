<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Decides the request locale, direction, timezone and currency.
 *
 * Precedence: ?lang= query → session → signed-in user profile →
 * Accept-Language header → application default.
 */
class HandleLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('nexora.locales'));

        $locale = collect([
            $request->query('lang'),
            $request->session()->get('locale'),
            $request->user()?->locale,
            $this->fromHeader($request, $supported),
            config('app.locale'),
        ])->first(fn ($candidate) => $candidate && in_array($candidate, $supported, true));

        App::setLocale($locale);
        $request->session()->put('locale', $locale);

        // Timezone follows the signed-in user so every timestamp reads locally.
        if ($tz = $request->user()?->timezone) {
            config(['app.display_timezone' => $tz]);
        }

        // Currency follows an explicit choice, then the user, then the locale.
        $currency = $request->query('currency')
            ?? $request->session()->get('currency')
            ?? $request->user()?->currency
            ?? config("nexora.locales.{$locale}.currency")
            ?? config('nexora.billing.default_currency');

        if (array_key_exists($currency, config('nexora.currencies'))) {
            $request->session()->put('currency', $currency);
        }

        view()->share('currentLocale', $locale);
        view()->share('textDirection', config("nexora.locales.{$locale}.dir", 'ltr'));

        return $next($request);
    }

    protected function fromHeader(Request $request, array $supported): ?string
    {
        foreach (explode(',', (string) $request->header('Accept-Language')) as $chunk) {
            $code = strtolower(substr(trim(explode(';', $chunk)[0]), 0, 2));
            if (in_array($code, $supported, true)) {
                return $code;
            }
        }

        return null;
    }
}
