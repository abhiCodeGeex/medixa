<?php

use App\Http\Controllers\Mavira\PatientPinController;
use Illuminate\Support\Facades\Route;

// Scan-page PIN - see routes/mavira.php.

// Owner: turn the scan-page PIN on/off and set/change it.
Route::middleware('auth')->group(function (): void {
    Route::get('/care/patients/{patient}/pin', [PatientPinController::class, 'edit'])->name('mavira.patients.pin.edit');
    Route::put('/care/patients/{patient}/pin', [PatientPinController::class, 'update'])->name('mavira.patients.pin.update');
});

// Public: a visitor enters the PIN on the scan page. 5 attempts per minute per token + IP are
// counted in the controller (RateLimiter); the IP throttle here is only a backstop.
Route::post('/m/{token}/pin', [PatientPinController::class, 'unlock'])
    ->middleware('throttle:20,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('mavira.scan.pin');
