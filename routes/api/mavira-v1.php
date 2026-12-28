<?php

use App\Http\Controllers\Api\V1\AlertController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CareNoteController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\Middleware\EnsureApiAccountReady;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PushSubscriptionController;
use App\Http\Controllers\Api\V1\ScanController;
use Illuminate\Support\Facades\Route;

/*
| Mavira Health API v1 (/api/v1) for the mobile web app (/care/app) and native phone / watch apps.
| Sanctum personal access tokens (Authorization: Bearer ...). Reference: docs/api.md.
*/
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Per-email+IP lockout is applied in AuthController::token (5 failures / minute).
    Route::post('/auth/token', [AuthController::class, 'token'])->middleware('throttle:20,1')->name('auth.token');

    Route::middleware(['auth:sanctum', 'throttle:120,1', EnsureApiAccountReady::class])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        // Patients (docs/owners-patients-spec.md, section 8).
        Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
        Route::get('/patients/{patient}', [PatientController::class, 'show'])->whereNumber('patient')->name('patients.show');
        Route::get('/patients/{patient}/photo', [PatientController::class, 'photo'])->whereNumber('patient')->name('patients.photo');
        Route::get('/patients/{patient}/care-notes', [CareNoteController::class, 'index'])->whereNumber('patient')->name('patients.care-notes.index');
        Route::post('/patients/{patient}/care-notes', [CareNoteController::class, 'store'])->whereNumber('patient')->name('patients.care-notes.store');

        Route::post('/scan', [ScanController::class, 'resolve'])->middleware('throttle:30,1')->name('scan');

        Route::get('/alerts', [AlertController::class, 'index'])->name('alerts.index');
        Route::post('/alerts/read-all', [AlertController::class, 'readAll'])->name('alerts.read-all');
        Route::post('/alerts/{id}/read', [AlertController::class, 'read'])->name('alerts.read');

        Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push.store');
        Route::delete('/push-subscriptions', [PushSubscriptionController::class, 'destroy'])->name('push.destroy');

        // Native phone / watch apps: Firebase Cloud Messaging device tokens.
        Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::delete('/devices', [DeviceController::class, 'destroy'])->name('devices.destroy');
    });
});
