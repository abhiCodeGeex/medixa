<?php

use App\Http\Controllers\Mavira\DeviceController;
use App\Http\Controllers\Mavira\PatientPhotoController;
use App\Http\Controllers\Mavira\ScanController;
use Illuminate\Support\Facades\Route;

// Mavira Health scan routes - see routes/mavira.php.

// Public scan URL held by the QR code and the NFC tag (NFC tags carry ?t=nfc).
Route::get('/m/{token}', [ScanController::class, 'show'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('mavira.scan.show');

// Public "Alert carers" from the emergency view (no login: responders / paramedics).
// 3 per minute per IP, plus config('mavira.public_alert_cooldown_minutes') per ID in the controller.
Route::post('/m/{token}/alert', [ScanController::class, 'alert'])
    ->middleware('throttle:3,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('mavira.scan.alert');

// Photo for the guest emergency view (only while the ID is active and the public view is on).
Route::get('/m/{token}/photo', [PatientPhotoController::class, 'scan'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('mavira.scan.photo');

Route::middleware('auth')->group(function (): void {
    Route::get('/care/devices', [DeviceController::class, 'index'])->name('mavira.devices.index');
    Route::get('/care/patients/{patient}/qr.svg', [DeviceController::class, 'qr'])->name('mavira.devices.qr');
    Route::get('/care/patients/{patient}/id-card', [DeviceController::class, 'card'])->name('mavira.devices.card');
    Route::patch('/care/patients/{patient}/device', [DeviceController::class, 'update'])->name('mavira.devices.update');
    Route::post('/care/patients/{patient}/device/replace', [DeviceController::class, 'replace'])->name('mavira.devices.replace');
});
