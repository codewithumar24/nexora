<?php

use App\Http\Controllers\Account\AlertController;
use App\Http\Controllers\Account\BillingController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\NotificationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\ReportController;
use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Account\WorkspaceController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
| Customer area — prefix "account", name "account.".
| Everything here is behind sign-in, an active account and the second factor.
*/

Route::middleware(['auth.custom', 'active', 'twofactor'])->group(function () {

    /* ---- Dashboard & analytics ---- */
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/data', [DashboardController::class, 'data'])->name('data');
    Route::get('/analytics', [DashboardController::class, 'analytics'])->name('analytics');
    Route::post('/assistant', [DashboardController::class, 'ask'])->middleware('throttle:30,1')->name('assistant');

    /* ---- Reports ---- */
    Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{report}', 'show')->name('show');
        Route::get('/{report}/download', 'download')->name('download');
        Route::delete('/{report}', 'destroy')->name('destroy');
        Route::post('/schedules', 'storeSchedule')->name('schedules.store');
        Route::patch('/schedules/{schedule}/toggle', 'toggleSchedule')->name('schedules.toggle');
        Route::delete('/schedules/{schedule}', 'destroySchedule')->name('schedules.destroy');
    });

    /* ---- Alerts ---- */
    Route::prefix('alerts')->name('alerts.')->controller(AlertController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::patch('/{alert}/acknowledge', 'acknowledge')->name('acknowledge');
        Route::patch('/{alert}/resolve', 'resolve')->name('resolve');
        Route::post('/rules', 'storeRule')->name('rules.store');
        Route::patch('/rules/{rule}/toggle', 'toggleRule')->name('rules.toggle');
        Route::delete('/rules/{rule}', 'destroyRule')->name('rules.destroy');
    });

    /* ---- Workspace & team ---- */
    Route::prefix('workspace')->name('workspace.')->controller(WorkspaceController::class)->group(function () {
        // Reached when an account has no workspace yet — must sit above the
        // routes that assume one exists.
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');

        Route::get('/', 'edit')->name('edit');
        Route::put('/', 'update')->name('update');
        Route::post('/invite', 'invite')->name('invite');
        Route::delete('/invite/{invitation}', 'revokeInvite')->name('invite.revoke');
        Route::delete('/member/{member}', 'removeMember')->name('member.remove');
        Route::post('/switch/{organization}', 'switchTo')->name('switch');
        Route::get('/sources', 'sources')->name('sources');
        Route::post('/sources', 'connectSource')->name('sources.connect');
        Route::delete('/sources/{source}', 'disconnectSource')->name('sources.disconnect');
    });

    /* ---- Profile ---- */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/notifications', [ProfileController::class, 'updateNotifications'])->name('profile.notifications');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /* ---- Security ---- */
    Route::prefix('security')->name('security.')->group(function () {
        Route::get('/', [SecurityController::class, 'index'])->name('index');
        Route::delete('/devices/{device}', [SecurityController::class, 'forgetDevice'])->name('devices.forget');
        Route::post('/tokens', [SecurityController::class, 'createToken'])->name('tokens.store');
        Route::delete('/tokens/{token}', [SecurityController::class, 'revokeToken'])->name('tokens.revoke');
        Route::post('/sessions/end-others', [SecurityController::class, 'signOutOtherSessions'])->name('sessions.end');

        Route::get('/two-factor', [TwoFactorController::class, 'setup'])->name('two-factor');
        Route::post('/two-factor', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
        Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
        Route::post('/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->name('two-factor.recovery');

        Route::delete('/social/{provider}', [SocialAuthController::class, 'destroy'])->name('social.destroy');
    });

    /* ---- Billing ---- */
    Route::prefix('billing')->name('billing.')->controller(BillingController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/plans', 'plans')->name('plans');
        Route::post('/subscribe', 'subscribe')->name('subscribe');
        Route::post('/cancel', 'cancel')->name('cancel');
        Route::post('/resume', 'resume')->name('resume');
        Route::get('/invoices/{invoice}', 'invoice')->name('invoice');
        Route::get('/invoices/{invoice}/download', 'downloadInvoice')->name('invoice.download');
        Route::post('/payment-methods', 'storePaymentMethod')->name('payment-methods.store');
        Route::delete('/payment-methods/{method}', 'destroyPaymentMethod')->name('payment-methods.destroy');
    });

    /* ---- Notifications ---- */
    Route::prefix('notifications')->name('notifications.')->controller(NotificationController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/recent', 'recent')->name('recent');
        Route::patch('/{id}/read', 'markRead')->name('read');
        Route::post('/read-all', 'markAllRead')->name('read-all');
        Route::delete('/{id}', 'destroy')->name('destroy');
    });
});
