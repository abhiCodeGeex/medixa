<?php

use App\Http\Controllers\Medixa\MobileAppController;
use App\Http\Controllers\Medixa\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

// Medixa app routes - see routes/medixa.php.

// Installable mobile web app (PWA). Public shell: it signs in via the API, not the session.
Route::get('/care/app', [MobileAppController::class, 'show'])->name('medixa.app');

// Web Push for website users (session + CSRF). Used by public/js/medixa-push.js.
Route::middleware('auth')->group(function (): void {
    Route::post('/care/push-subscriptions', [PushSubscriptionController::class, 'store'])->middleware('throttle:30,1')->name('medixa.push.store');
    Route::delete('/care/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:30,1')->name('medixa.push.destroy');
});
