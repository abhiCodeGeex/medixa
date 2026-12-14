<?php

use App\Http\Controllers\Medixa\PatientSendController;
use Illuminate\Support\Facades\Route;

// "Send to" on the owner's patient page: email a link to this patient's profile (owner only).
Route::middleware('auth')->prefix('/care/patients')->name('medixa.patients.')->group(function (): void {
    Route::post('/{patient}/send', [PatientSendController::class, 'store'])->middleware('throttle:10,1')->name('send');
});
