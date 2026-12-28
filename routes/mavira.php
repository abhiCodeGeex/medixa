<?php

/*
|--------------------------------------------------------------------------
| Mavira Health routes
|--------------------------------------------------------------------------
| Care app lives under /care (auth), public scan pages under /m/{token}, marketing
| pages at the site root. Each area has its own file in routes/mavira/.
| Route names: mavira.* (care app), mavira.scan.* (public scan), mavira.site.* (marketing).
*/

use App\Http\Controllers\Mavira\AuthController;
use App\Http\Controllers\Mavira\EmailVerificationController;
use App\Http\Middleware\Mavira\EnsureCareAccountReady;
use App\Http\Controllers\Mavira\PasswordResetController;
use App\Http\Controllers\Mavira\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/care/login', [AuthController::class, 'showLogin'])->name('mavira.login');
    Route::post('/care/login', [AuthController::class, 'login'])->name('mavira.login.submit');
    Route::get('/care/register', [AuthController::class, 'showRegister'])->name('mavira.register');
    Route::post('/care/register', [AuthController::class, 'register'])->name('mavira.register.submit');

    // Forgot / reset password.
    Route::get('/care/forgot-password', [PasswordResetController::class, 'request'])->name('mavira.password.request');
    Route::post('/care/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:6,1')->name('mavira.password.email');
    Route::get('/care/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('mavira.password.reset');
    Route::post('/care/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('mavira.password.update');

    // Second step of login when two-factor is on.
    Route::get('/care/two-factor-challenge', [TwoFactorController::class, 'challenge'])->name('mavira.two-factor.challenge');
    Route::post('/care/two-factor-challenge', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:10,1')->name('mavira.two-factor.verify');
});
Route::post('/care/logout', [AuthController::class, 'logout'])->middleware('auth')->name('mavira.logout');

// Two-factor settings.
Route::middleware('auth')->group(function (): void {
    Route::get('/care/settings/two-factor', [TwoFactorController::class, 'show'])->name('mavira.settings.two-factor');
    Route::post('/care/settings/two-factor', [TwoFactorController::class, 'enable'])->name('mavira.settings.two-factor.enable');
    Route::delete('/care/settings/two-factor', [TwoFactorController::class, 'disable'])->name('mavira.settings.two-factor.disable');
    Route::post('/care/settings/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate'])->name('mavira.settings.two-factor.recovery');

    // Email confirmation for new care accounts.
    Route::get('/care/verify-email', [EmailVerificationController::class, 'notice'])->name('mavira.verification.notice');
    Route::post('/care/verify-email/resend', [EmailVerificationController::class, 'send'])->middleware('throttle:6,1')->name('mavira.verification.send');
    Route::get('/care/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['signed', 'throttle:6,1'])->name('mavira.verification.verify');
});

require __DIR__.'/mavira/site.php';          // marketing pages (public)

// Everything below: logged-in users must have a confirmed email, and two-factor when their account
// requires it (EnsureCareAccountReady). Guests pass straight through to `auth` / public pages.
Route::middleware(EnsureCareAccountReady::class)->group(function (): void {
    require __DIR__.'/mavira/scan.php';          // /m/{token} public scan + /care/devices, ID cards, QR
    require __DIR__.'/mavira/dashboard.php';     // /care dashboard, care notes, reports, settings
    require __DIR__.'/mavira/patients.php';  // /care/patients: patients, sections, section ticks
    require __DIR__.'/mavira/patient-documents.php'; // patient document repository (upload / delete)
    require __DIR__.'/mavira/patient-send.php';      // "Send to": email a patient's profile link
    require __DIR__.'/mavira/patient-pin.php';       // scan-page PIN settings
    require __DIR__.'/mavira/access.php';        // owner / user invitations (set a password)
    require __DIR__.'/mavira/users.php';         // an owner's users (role, Edit Profile, patients)
    require __DIR__.'/mavira/notifications.php'; // the bell + /care/notifications
    require __DIR__.'/mavira/alerts.php';        // alerts inbox + alert preferences (config mavira.features.alerts_page)
    require __DIR__.'/mavira/orders.php';        // ID card / wristband orders (config mavira.features.orders)
    require __DIR__.'/mavira/app.php';           // installable mobile web app (PWA) + push subscriptions
});
