<?php

use App\Http\Controllers\Mavira\MobileAppController;
use App\Http\Controllers\Mavira\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

// Mavira Health app routes - see routes/mavira.php.

// Installable mobile web app (PWA). Public shell: it signs in via the API, not the session.
Route::get('/care/app', [MobileAppController::class, 'show'])->name('mavira.app');

// Web Push for website users (session + CSRF). Used by public/js/mavira-push.js.
Route::middleware('auth')->group(function (): void {
    Route::post('/care/push-subscriptions', [PushSubscriptionController::class, 'store'])->middleware('throttle:30,1')->name('mavira.push.store');
    Route::delete('/care/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->middleware('throttle:30,1')->name('mavira.push.destroy');
});
