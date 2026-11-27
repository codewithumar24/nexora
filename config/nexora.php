<?php

/*
|--------------------------------------------------------------------------
| NEXORA platform configuration
|--------------------------------------------------------------------------
| Everything product-specific lives here so operators can tune the platform
| without touching application code.
*/

return [

    'brand' => [
        'name'      => 'NEXORA',
        'tagline'   => 'Turn your business data into your next move.',
        'support'   => 'support@nexora.io',
        'sales'     => 'sales@nexora.io',
        'phone'     => '+1 (415) 555-0142',
        'address'   => '55 Harrison Street, Suite 400, San Francisco, CA 94105',
    ],

    'auth' => [
        'methods' => [
            'password'    => true,   // email + password
            'otp'         => true,   // email one-time code
            'magic_link'  => true,   // passwordless email link
            'sms'         => true,   // phone one-time code
            'social'      => true,   // Google / GitHub / LinkedIn
            'totp'        => true,   // authenticator app second factor
            'recovery'    => true,   // one-time recovery codes
        ],
        'otp_ttl_minutes'        => (int) env('NEXORA_OTP_TTL', 10),
        'magic_link_ttl_minutes' => (int) env('NEXORA_MAGIC_LINK_TTL', 15),
        'max_attempts'           => (int) env('NEXORA_MAX_LOGIN_ATTEMPTS', 5),
        'lockout_minutes'        => (int) env('NEXORA_LOCKOUT_MINUTES', 15),
        'password_expiry_days'   => 180,
        'remember_days'          => 30,
        'session_idle_minutes'   => 60,
    ],

    'billing' => [
        'trial_days'       => (int) env('NEXORA_TRIAL_DAYS', 14),
        'grace_days'       => 7,
        'default_currency' => env('NEXORA_DEFAULT_CURRENCY', 'USD'),
        'invoice_prefix'   => 'NX',
        'tax_inclusive'    => false,
    ],

    'locales' => [
        'en' => ['name' => 'English',  'native' => 'English',  'dir' => 'ltr', 'flag' => 'us', 'currency' => 'USD'],
        'fr' => ['name' => 'French',   'native' => 'Français', 'dir' => 'ltr', 'flag' => 'fr', 'currency' => 'EUR'],
        'es' => ['name' => 'Spanish',  'native' => 'Español',  'dir' => 'ltr', 'flag' => 'es', 'currency' => 'EUR'],
        'ar' => ['name' => 'Arabic',   'native' => 'العربية',  'dir' => 'rtl', 'flag' => 'ae', 'currency' => 'AED'],
        'ur' => ['name' => 'Urdu',     'native' => 'اردو',     'dir' => 'rtl', 'flag' => 'pk', 'currency' => 'PKR'],
    ],

  'currencies' => [
    'USD' => [
        'name' => 'US Dollar',
        'symbol' => '$',
        'rate' => 1.0000,
        'decimals' => 2,
    ],

    'EUR' => [
        'name' => 'Euro',
        'symbol' => '€',
        'rate' => 0.9200,
        'decimals' => 2,
    ],

    'GBP' => [
        'name' => 'British Pound',
        'symbol' => '£',
        'rate' => 0.7900,
        'decimals' => 2,
    ],

    'AED' => [
        'name' => 'UAE Dirham',
        'symbol' => 'د.إ',
        'rate' => 3.6725,
        'decimals' => 2,
    ],

    'PKR' => [
        'name' => 'Pakistani Rupee',
        'symbol' => 'Rs',
        'rate' => 278.50,
        'decimals' => 0,
    ],

    'INR' => [
        'name' => 'Indian Rupee',
        'symbol' => '₹',
        'rate' => 83.400,
        'decimals' => 0,
    ],
],

    'uploads' => [
        'avatar_max_kb' => 2048,
        'media_max_kb'  => 10240,
        'mimes'         => ['jpg', 'jpeg', 'png', 'webp', 'svg', 'mp4', 'webm', 'pdf'],
    ],

    'exports' => [
        'formats'  => ['csv', 'xlsx', 'pdf', 'json'],
        'row_cap'  => 100000,
        'retention_days' => 7,
    ],

    'security' => [
        'audit_retention_days'  => 365,
        'activity_retention_days' => 90,
        'force_https' => env('APP_ENV') === 'production',
    ],
];
