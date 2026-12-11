<?php

use App\Http\Controllers\Medixa\OrderController;
use App\Http\Middleware\Medixa\EnsureFeatureEnabled;
use Illuminate\Support\Facades\Route;

// Medixa orders routes - see routes/medixa.php. ID cards / NFC wristbands (Stripe or invoice).
// 404 while config('medixa.features.orders') is off.
// The Stripe webhook lives in routes/api/stripe.php.
Route::middleware(['auth', EnsureFeatureEnabled::class.':orders'])->group(function (): void {
    Route::get('/care/orders', [OrderController::class, 'index'])->name('medixa.orders.index');
    Route::get('/care/orders/new', [OrderController::class, 'create'])->name('medixa.orders.create');
    Route::post('/care/orders', [OrderController::class, 'store'])->middleware('throttle:20,1')->name('medixa.orders.store');
    Route::get('/care/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('medixa.orders.show');
    Route::post('/care/orders/{order}/pay', [OrderController::class, 'pay'])->whereNumber('order')->name('medixa.orders.pay');
    Route::post('/care/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('medixa.orders.cancel');
});
