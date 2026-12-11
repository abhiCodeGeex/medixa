<?php

use App\Http\Controllers\Api\V1\AlertController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CareNoteController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\Middleware\EnsureApiAccountReady;
use App\Http\Controllers\Api\V1\ParticipantController;
use App\Http\Controllers\Api\V1\PushSubscriptionController;
use App\Http\Controllers\Api\V1\ScanController;
use Illuminate\Support\Facades\Route;

/*
| Medixa API v1 (/api/v1) for the mobile web app (/care/app) and native phone / watch apps.
| Sanctum personal access tokens (Authorization: Bearer ...). Reference: docs/api.md.
*/
Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Per-email+IP lockout is applied in AuthController::token (5 failures / minute).
    Route::post('/auth/token', [AuthController::class, 'token'])->middleware('throttle:20,1')->name('auth.token');

    Route::middleware(['auth:sanctum', 'throttle:120,1', EnsureApiAccountReady::class])->group(function (): void {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        // Patients (docs/owners-patients-spec.md, section 8). /participants/... are kept as aliases.
        foreach (['patients' => 'patients', 'participants' => 'participants'] as $uri => $name) {
            Route::get("/{$uri}", [ParticipantController::class, 'index'])->name("{$name}.index");
            Route::get("/{$uri}/{participant}", [ParticipantController::class, 'show'])->whereNumber('participant')->name("{$name}.show");
            Route::get("/{$uri}/{participant}/photo", [ParticipantController::class, 'photo'])->whereNumber('participant')->name("{$name}.photo");
            Route::get("/{$uri}/{participant}/care-notes", [CareNoteController::class, 'index'])->whereNumber('participant')
                ->name($uri === 'patients' ? 'patients.care-notes.index' : 'care-notes.index');
            Route::post("/{$uri}/{participant}/care-notes", [CareNoteController::class, 'store'])->whereNumber('participant')
                ->name($uri === 'patients' ? 'patients.care-notes.store' : 'care-notes.store');
        }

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
