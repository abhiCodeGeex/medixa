<?php

/*
|--------------------------------------------------------------------------
| Medixa routes
|--------------------------------------------------------------------------
| Care app lives under /care (auth), public scan pages under /m/{token}, marketing
| pages at the site root. Each area has its own file in routes/medixa/.
| Route names: medixa.* (care app), medixa.scan.* (public scan), medixa.site.* (marketing).
*/

use App\Http\Controllers\Medixa\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/care/login', [AuthController::class, 'showLogin'])->name('medixa.login');
    Route::post('/care/login', [AuthController::class, 'login'])->name('medixa.login.submit');
    Route::get('/care/register', [AuthController::class, 'showRegister'])->name('medixa.register');
    Route::post('/care/register', [AuthController::class, 'register'])->name('medixa.register.submit');
});
Route::post('/care/logout', [AuthController::class, 'logout'])->middleware('auth')->name('medixa.logout');

require __DIR__.'/medixa/site.php';          // marketing pages (public)
require __DIR__.'/medixa/scan.php';          // /m/{token} public scan + /care/devices, ID cards, QR
require __DIR__.'/medixa/dashboard.php';     // /care dashboard, care notes, reports, settings
require __DIR__.'/medixa/participants.php';  // participants, sections, show/hide, permission matrix
require __DIR__.'/medixa/access.php';        // invitations, levels, access page
