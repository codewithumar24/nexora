<?php

use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SupportController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Admin console — prefix "admin", name "admin.".
| Sign-in + active account + second factor, then per-route permission checks.
*/

Route::middleware(['auth.custom', 'active', 'twofactor', 'permission:admin.access'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/health', [DashboardController::class, 'health'])->name('health');

    /* ---------------- People ---------------- */

    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:users.view')->name('index');
        Route::get('/create', 'create')->middleware('permission:users.create')->name('create');
        Route::post('/', 'store')->middleware('permission:users.create')->name('store');
        Route::post('/bulk', 'bulk')->middleware('permission:users.update')->name('bulk');
        Route::get('/export', 'export')->middleware('permission:users.export')->name('export');
        Route::get('/{user}', 'show')->middleware('permission:users.view')->name('show');
        Route::get('/{user}/edit', 'edit')->middleware('permission:users.update')->name('edit');
        Route::put('/{user}', 'update')->middleware('permission:users.update')->name('update');
        Route::put('/{user}/permissions', 'updatePermissions')->middleware('permission:roles.manage')->name('permissions');
        Route::post('/{user}/suspend', 'suspend')->middleware('permission:users.suspend')->name('suspend');
        Route::post('/{user}/force-password-reset', 'forcePasswordReset')->middleware('permission:users.update')->name('force-reset');
        Route::post('/{user}/impersonate', 'impersonate')->middleware('permission:users.impersonate')->name('impersonate');
        Route::post('/{uuid}/restore', 'restore')->middleware('permission:users.delete')->name('restore');
        Route::delete('/{user}', 'destroy')->middleware('permission:users.delete')->name('destroy');
    });

    Route::post('/stop-impersonating', [UserController::class, 'stopImpersonating'])->name('stop-impersonating');

    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('/permissions', [RoleController::class, 'permissions'])->name('permissions.index');
        Route::post('/permissions', [RoleController::class, 'storePermission'])->name('permissions.store');
        Route::delete('/permissions/{permission}', [RoleController::class, 'destroyPermission'])->name('permissions.destroy');
    });

    /* ---------------- Money ---------------- */

    Route::prefix('billing')->name('billing.')->controller(BillingController::class)
        ->middleware('permission:billing.view')->group(function () {
            Route::get('/', 'overview')->name('overview');
            Route::get('/plans', 'plans')->name('plans');
            Route::post('/plans', 'storePlan')->middleware('permission:billing.manage')->name('plans.store');
            Route::put('/plans/{plan}', 'updatePlan')->middleware('permission:billing.manage')->name('plans.update');
            Route::delete('/plans/{plan}', 'destroyPlan')->middleware('permission:billing.manage')->name('plans.destroy');

            Route::get('/subscriptions', 'subscriptions')->name('subscriptions');
            Route::post('/subscriptions/{subscription}/cancel', 'cancelSubscription')->middleware('permission:billing.manage')->name('subscriptions.cancel');
            Route::post('/subscriptions/{subscription}/extend-trial', 'extendTrial')->middleware('permission:billing.manage')->name('subscriptions.extend');

            Route::get('/invoices', 'invoices')->name('invoices');
            Route::get('/invoices/export', 'exportInvoices')->middleware('permission:billing.export')->name('invoices.export');
            Route::get('/invoices/{invoice}', 'showInvoice')->name('invoices.show');
            Route::post('/invoices/{invoice}/mark-paid', 'markInvoicePaid')->middleware('permission:billing.manage')->name('invoices.paid');
            Route::post('/invoices/{invoice}/refund', 'refundInvoice')->middleware('permission:billing.refund')->name('invoices.refund');

            Route::get('/coupons', 'coupons')->name('coupons');
            Route::post('/coupons', 'storeCoupon')->middleware('permission:billing.manage')->name('coupons.store');
            Route::patch('/coupons/{coupon}/toggle', 'toggleCoupon')->middleware('permission:billing.manage')->name('coupons.toggle');
            Route::delete('/coupons/{coupon}', 'destroyCoupon')->middleware('permission:billing.manage')->name('coupons.destroy');
        });

    /* ---------------- Content ---------------- */

    Route::prefix('content')->name('content.')->controller(ContentController::class)
        ->middleware('permission:content.view')->group(function () {
            Route::get('/posts', 'posts')->name('posts.index');
            Route::get('/posts/create', 'createPost')->middleware('permission:posts.create')->name('posts.create');
            Route::post('/posts', 'storePost')->middleware('permission:posts.create')->name('posts.store');
            Route::get('/posts/{post}/edit', 'editPost')->middleware('permission:posts.update')->name('posts.edit');
            Route::put('/posts/{post}', 'updatePost')->middleware('permission:posts.update')->name('posts.update');
            Route::delete('/posts/{post}', 'destroyPost')->middleware('permission:posts.delete')->name('posts.destroy');

            Route::get('/categories', 'categories')->name('categories');
            Route::post('/categories', 'storeCategory')->middleware('permission:content.manage')->name('categories.store');
            Route::delete('/categories/{category}', 'destroyCategory')->middleware('permission:content.manage')->name('categories.destroy');

            Route::get('/testimonials', 'testimonials')->name('testimonials');
            Route::post('/testimonials', 'storeTestimonial')->middleware('permission:content.manage')->name('testimonials.store');
            Route::delete('/testimonials/{testimonial}', 'destroyTestimonial')->middleware('permission:content.manage')->name('testimonials.destroy');

            Route::get('/faqs', 'faqs')->name('faqs');
            Route::post('/faqs', 'storeFaq')->middleware('permission:content.manage')->name('faqs.store');
            Route::put('/faqs/{faq}', 'updateFaq')->middleware('permission:content.manage')->name('faqs.update');
            Route::delete('/faqs/{faq}', 'destroyFaq')->middleware('permission:content.manage')->name('faqs.destroy');

            Route::get('/case-studies', 'caseStudies')->name('case-studies');
            Route::post('/case-studies', 'storeCaseStudy')->middleware('permission:content.manage')->name('case-studies.store');
            Route::delete('/case-studies/{caseStudy}', 'destroyCaseStudy')->middleware('permission:content.manage')->name('case-studies.destroy');

            Route::get('/pages', 'pages')->name('pages');
            Route::post('/pages', 'storePage')->middleware('permission:content.manage')->name('pages.store');
            Route::put('/pages/{page}', 'updatePage')->middleware('permission:content.manage')->name('pages.update');

            Route::get('/team', 'team')->name('team');
            Route::post('/team', 'storeTeamMember')->middleware('permission:content.manage')->name('team.store');
            Route::delete('/team/{member}', 'destroyTeamMember')->middleware('permission:content.manage')->name('team.destroy');

            Route::get('/jobs', 'jobs')->name('jobs');
            Route::post('/jobs', 'storeJob')->middleware('permission:content.manage')->name('jobs.store');
            Route::delete('/jobs/{job}', 'destroyJob')->middleware('permission:content.manage')->name('jobs.destroy');
        });

    /* ---------------- Support ---------------- */

    Route::prefix('support')->name('support.')->controller(SupportController::class)
        ->middleware('permission:support.view')->group(function () {
            Route::get('/messages', 'messages')->name('messages');
            Route::get('/messages/{message}', 'showMessage')->name('messages.show');
            Route::post('/messages/{message}/reply', 'replyToMessage')->middleware('permission:support.reply')->name('messages.reply');
            Route::post('/messages/{message}/assign', 'assignMessage')->name('messages.assign');
            Route::patch('/messages/{message}/status', 'updateMessageStatus')->name('messages.status');
            Route::delete('/messages/{message}', 'destroyMessage')->name('messages.destroy');

            Route::get('/tickets', 'tickets')->name('tickets');
            Route::get('/tickets/{ticket}', 'showTicket')->name('tickets.show');
            Route::post('/tickets/{ticket}/reply', 'replyToTicket')->middleware('permission:support.reply')->name('tickets.reply');

            Route::get('/demos', 'demoRequests')->name('demos');
            Route::put('/demos/{demo}', 'updateDemoRequest')->name('demos.update');

            Route::get('/subscribers', 'subscribers')->name('subscribers');
            Route::delete('/subscribers/{subscriber}', 'destroySubscriber')->name('subscribers.destroy');
        });

    /* ---------------- System ---------------- */

    Route::prefix('system')->name('system.')->controller(SystemController::class)->group(function () {
        Route::get('/settings', 'settings')->middleware('permission:settings.view')->name('settings');
        Route::put('/settings', 'updateSettings')->middleware('permission:settings.update')->name('settings.update');

        Route::get('/flags', 'flags')->middleware('permission:settings.view')->name('flags');
        Route::post('/flags', 'storeFlag')->middleware('permission:settings.update')->name('flags.store');
        Route::put('/flags/{flag}', 'updateFlag')->middleware('permission:settings.update')->name('flags.update');
        Route::patch('/flags/{flag}/toggle', 'toggleFlag')->middleware('permission:settings.update')->name('flags.toggle');

        Route::get('/announcements', 'announcements')->middleware('permission:settings.view')->name('announcements');
        Route::post('/announcements', 'storeAnnouncement')->middleware('permission:settings.update')->name('announcements.store');
        Route::delete('/announcements/{announcement}', 'destroyAnnouncement')->middleware('permission:settings.update')->name('announcements.destroy');

        Route::get('/activity', 'activity')->middleware('permission:logs.view')->name('activity');
        Route::get('/audit', 'audit')->middleware('permission:logs.view')->name('audit');
        Route::get('/security', 'security')->middleware('permission:logs.view')->name('security');
        Route::get('/emails', 'emails')->middleware('permission:logs.view')->name('emails');

        Route::get('/languages', 'languages')->middleware('permission:settings.view')->name('languages');
        Route::put('/languages/{language}', 'updateLanguage')->middleware('permission:settings.update')->name('languages.update');
        Route::post('/translations', 'storeTranslation')->middleware('permission:settings.update')->name('translations.store');

        Route::get('/maintenance', 'maintenance')->middleware('permission:system.maintenance')->name('maintenance');
        Route::post('/maintenance', 'runMaintenance')->middleware('permission:system.maintenance')->name('maintenance.run');
    });

    Route::prefix('exports')->name('exports.')->controller(SystemController::class)
        ->middleware('permission:exports.create')->group(function () {
            Route::get('/', 'exports')->name('index');
            Route::post('/', 'createExport')->name('store');
            Route::get('/{export}/download', 'downloadExport')->name('download');
            Route::delete('/{export}', 'destroyExport')->name('destroy');
        });
});
