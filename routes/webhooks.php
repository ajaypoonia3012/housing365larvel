<?php

use App\Crm\Accounting\Http\Controllers\CrmWebhookController;
use Illuminate\Support\Facades\Route;

// Payment & E-Sign Webhooks (CSRF exempted in bootstrap/app.php)
Route::post('/webhooks/stripe', [CrmWebhookController::class, 'stripe'])
    ->name('webhooks.stripe')
    ->middleware('throttle:60,1');
Route::post('/webhooks/esign', [CrmWebhookController::class, 'esign'])
    ->name('webhooks.esign')
    ->middleware('throttle:60,1');
