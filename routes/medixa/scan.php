<?php

use App\Http\Controllers\Medixa\DeviceController;
use App\Http\Controllers\Medixa\ParticipantPhotoController;
use App\Http\Controllers\Medixa\ScanController;
use Illuminate\Support\Facades\Route;

// Medixa scan routes - see routes/medixa.php.

// Public scan URL held by the QR code and the NFC tag (NFC tags carry ?t=nfc).
Route::get('/m/{token}', [ScanController::class, 'show'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('medixa.scan.show');

// Public "Alert carers" from the emergency view (no login: responders / paramedics).
// 3 per minute per IP, plus config('medixa.public_alert_cooldown_minutes') per ID in the controller.
Route::post('/m/{token}/alert', [ScanController::class, 'alert'])
    ->middleware('throttle:3,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('medixa.scan.alert');

// Photo for the guest emergency view (only while the ID is active and the public view is on).
Route::get('/m/{token}/photo', [ParticipantPhotoController::class, 'scan'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{10,100}')
    ->name('medixa.scan.photo');

Route::middleware('auth')->group(function (): void {
    Route::get('/care/devices', [DeviceController::class, 'index'])->name('medixa.devices.index');
    Route::get('/care/participants/{participant}/qr.svg', [DeviceController::class, 'qr'])->name('medixa.devices.qr');
    Route::get('/care/participants/{participant}/id-card', [DeviceController::class, 'card'])->name('medixa.devices.card');
    Route::patch('/care/participants/{participant}/device', [DeviceController::class, 'update'])->name('medixa.devices.update');
    Route::post('/care/participants/{participant}/device/replace', [DeviceController::class, 'replace'])->name('medixa.devices.replace');
});
