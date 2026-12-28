<?php

use App\Http\Controllers\Mavira\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// Stripe webhook route - see routes/api.php. No CSRF / session; the Stripe-Signature header is verified.
Route::post('/stripe/webhook', StripeWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('mavira.stripe.webhook');
