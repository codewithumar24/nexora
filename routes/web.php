<?php

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\MagicLinkController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\MarketingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public marketing site
|--------------------------------------------------------------------------
*/

Route::controller(MarketingController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/product', 'features')->name('features');
    Route::get('/solutions', 'solutions')->name('solutions');
    Route::get('/solutions/{caseStudy}', 'caseStudy')->name('case-study');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/integrations', 'integrations')->name('integrations');
    Route::get('/about', 'about')->name('about');
    Route::get('/careers', 'careers')->name('careers');
    Route::get('/blog', 'blog')->name('blog');
    Route::get('/blog/{post}', 'post')->name('blog.show');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'storeContact')->name('contact.store');
    Route::post('/request-demo', 'storeDemoRequest')->name('demo.store');
    Route::post('/subscribe', 'subscribe')->name('subscribe');
    Route::get('/unsubscribe/{token}', 'unsubscribe')->name('unsubscribe');
    Route::get('/language/{locale}', 'switchLocale')->name('locale.switch');
    Route::get('/currency/{currency}', 'switchCurrency')->name('currency.switch');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
});

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
| Five ways in: password, emailed code, SMS code, magic link and social.
*/

Route::middleware('guest.custom')->group(function () {
    Route::get('/signup', [RegisterController::class, 'show'])->name('register');
    Route::post('/signup', [RegisterController::class, 'store'])->name('register.store');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    // One-time code
    Route::get('/login/code', [OtpLoginController::class, 'show'])->name('login.otp');
    Route::post('/login/code', [OtpLoginController::class, 'send'])->name('login.otp.send');
    Route::get('/login/code/verify', [OtpLoginController::class, 'verifyForm'])->name('login.otp.verify');
    Route::post('/login/code/verify', [OtpLoginController::class, 'verify'])->name('login.otp.check');
    Route::post('/login/code/resend', [OtpLoginController::class, 'resend'])->name('login.otp.resend');

    // Magic link
    Route::get('/login/link', [MagicLinkController::class, 'show'])->name('login.magic');
    Route::post('/login/link', [MagicLinkController::class, 'send'])->name('login.magic.send');
    Route::get('/login/link/consume', [MagicLinkController::class, 'consume'])->name('login.magic.consume');

    // Social
    Route::get('/auth/{provider}', [SocialAuthController::class, 'redirect'])->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback');

    // Password reset
    Route::get('/password/forgot', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('/password/forgot', [PasswordController::class, 'sendLink'])->name('password.email');
    Route::get('/password/reset/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/password/reset', [PasswordController::class, 'reset'])->name('password.update');
});

Route::middleware('auth.custom')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Email verification
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')->name('verification.verify');
    Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')->name('verification.send');

    // Phone verification
    Route::post('/verify-phone/send', [PhoneVerificationController::class, 'send'])->name('phone.send');
    Route::post('/verify-phone/confirm', [PhoneVerificationController::class, 'confirm'])->name('phone.confirm');

    // Second factor challenge
    Route::get('/two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorController::class, 'verify'])->name('two-factor.verify');
    Route::post('/two-factor/resend', [TwoFactorController::class, 'resend'])->name('two-factor.resend');

    // Forced password change
    Route::get('/password/change-required', [PasswordController::class, 'forcedForm'])->name('password.forced');
    Route::post('/password/change-required', [PasswordController::class, 'forcedUpdate'])->name('password.forced.update');

    // Finish signup by connecting sources
    Route::post('/signup/sources', [RegisterController::class, 'connectSources'])->name('register.sources');
});

/*
|--------------------------------------------------------------------------
| CMS pages — kept last so it never shadows a named route above
|--------------------------------------------------------------------------
*/
// Catch-all CMS pages. Reserved prefixes are excluded so /account and /admin
// (registered later in bootstrap/app.php) are never swallowed by this route.
Route::get('/{page}', [MarketingController::class, 'page'])
    ->where('page', '(?!account$|admin$|api$)[a-z0-9-]+')
    ->name('page');
