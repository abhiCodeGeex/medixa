<?php

use App\Http\Controllers\Mavira\OrderController;
use App\Http\Middleware\Mavira\EnsureFeatureEnabled;
use Illuminate\Support\Facades\Route;

// Mavira Health orders routes - see routes/mavira.php. ID cards / NFC wristbands (Stripe or invoice).
// 404 while config('mavira.features.orders') is off.
// The Stripe webhook lives in routes/api/stripe.php.
Route::middleware(['auth', EnsureFeatureEnabled::class.':orders'])->group(function (): void {
    Route::get('/care/orders', [OrderController::class, 'index'])->name('mavira.orders.index');
    Route::get('/care/orders/new', [OrderController::class, 'create'])->name('mavira.orders.create');
    Route::post('/care/orders', [OrderController::class, 'store'])->middleware('throttle:20,1')->name('mavira.orders.store');
    Route::get('/care/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('mavira.orders.show');
    Route::post('/care/orders/{order}/pay', [OrderController::class, 'pay'])->whereNumber('order')->name('mavira.orders.pay');
    Route::post('/care/orders/{order}/cancel', [OrderController::class, 'cancel'])->whereNumber('order')->name('mavira.orders.cancel');
});
