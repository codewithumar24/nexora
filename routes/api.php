<?php

use App\Http\Controllers\Api\MetricApiController;
use App\Http\Controllers\Api\WebhookController;
use Illuminate\Support\Facades\Route;

/*
| Public API v1 — authenticated with a personal access token issued from the
| customer's security settings: Authorization: Bearer nx_xxx
*/

Route::prefix('v1')->middleware('api.token')->group(function () {
    Route::get('/metrics', [MetricApiController::class, 'index']);
    Route::get('/metrics/{metric}', [MetricApiController::class, 'show']);
    Route::get('/metrics/{metric}/series', [MetricApiController::class, 'series']);
    Route::get('/metrics/{metric}/forecast', [MetricApiController::class, 'forecast']);
    Route::post('/metrics/{metric}/values', [MetricApiController::class, 'store']);
    Route::get('/insights', [MetricApiController::class, 'insights']);
    Route::get('/me', fn (\Illuminate\Http\Request $r) => response()->json([
        'id'    => $r->user()->uuid,
        'name'  => $r->user()->name,
        'email' => $r->user()->email,
        'workspace' => $r->user()->currentOrganization?->only('uuid', 'name', 'currency'),
    ]));
});

Route::post('/webhooks/stripe', [WebhookController::class, 'stripe'])->name('webhooks.stripe');
