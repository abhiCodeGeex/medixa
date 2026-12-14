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
use App\Http\Controllers\Medixa\EmailVerificationController;
use App\Http\Middleware\Medixa\EnsureCareAccountReady;
use App\Http\Controllers\Medixa\PasswordResetController;
use App\Http\Controllers\Medixa\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/care/login', [AuthController::class, 'showLogin'])->name('medixa.login');
    Route::post('/care/login', [AuthController::class, 'login'])->name('medixa.login.submit');
    Route::get('/care/register', [AuthController::class, 'showRegister'])->name('medixa.register');
    Route::post('/care/register', [AuthController::class, 'register'])->name('medixa.register.submit');

    // Forgot / reset password.
    Route::get('/care/forgot-password', [PasswordResetController::class, 'request'])->name('medixa.password.request');
    Route::post('/care/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('medixa.password.email');
    Route::get('/care/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('medixa.password.reset');
    Route::post('/care/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('medixa.password.update');

    // Second step of login when two-factor is on.
    Route::get('/care/two-factor-challenge', [TwoFactorController::class, 'challenge'])->name('medixa.two-factor.challenge');
    Route::post('/care/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:10,1')->name('medixa.two-factor.verify');
});
Route::post('/care/logout', [AuthController::class, 'logout'])->middleware('auth')->name('medixa.logout');

// Two-factor settings.
Route::middleware('auth')->group(function (): void {
    Route::get('/care/settings/two-factor', [TwoFactorController::class, 'show'])->name('medixa.settings.two-factor');
    Route::post('/care/settings/two-factor', [TwoFactorController::class, 'enable'])->name('medixa.settings.two-factor.enable');
    Route::delete('/care/settings/two-factor', [TwoFactorController::class, 'disable'])->name('medixa.settings.two-factor.disable');
    Route::post('/care/settings/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate'])->name('medixa.settings.two-factor.recovery');

    // Email confirmation for new care accounts.
    Route::get('/care/verify-email', [EmailVerificationController::class, 'notice'])->name('medixa.verification.notice');
    Route::post('/care/verify-email/resend', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('medixa.verification.send');
    Route::get('/care/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('medixa.verification.verify');
});

require __DIR__.'/medixa/site.php';          // marketing pages (public)

// Everything below: logged-in users must have a confirmed email, and two-factor when their account
// requires it (EnsureCareAccountReady). Guests pass straight through to `auth` / public pages.
Route::middleware(EnsureCareAccountReady::class)->group(function (): void {
    require __DIR__.'/medixa/scan.php';          // /m/{token} public scan + /care/devices, ID cards, QR
    require __DIR__.'/medixa/dashboard.php';     // /care dashboard, care notes, reports, settings
    require __DIR__.'/medixa/patients.php';  // /care/patients: patients, sections, section ticks
    require __DIR__.'/medixa/patient-documents.php'; // patient document repository (upload / delete)
    require __DIR__.'/medixa/patient-send.php';      // "Send to": email a patient's profile link
    require __DIR__.'/medixa/patient-pin.php';       // scan-page PIN settings
    require __DIR__.'/medixa/access.php';        // owner / user invitations (set a password)
    require __DIR__.'/medixa/users.php';         // an owner's users (role, Edit Profile, patients)
    require __DIR__.'/medixa/notifications.php'; // the bell + /care/notifications
    require __DIR__.'/medixa/alerts.php';        // alerts inbox + alert preferences (config medixa.features.alerts_page)
    require __DIR__.'/medixa/orders.php';        // ID card / wristband orders (config medixa.features.orders)
    require __DIR__.'/medixa/app.php';           // installable mobile web app (PWA) + push subscriptions
});
