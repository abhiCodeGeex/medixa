<?php

use App\Http\Controllers\Mavira\PatientSendController;
use Illuminate\Support\Facades\Route;

// "Send to" on the owner's patient page: email a link to this patient's profile (owner only).
Route::middleware('auth')->prefix('/care/patients')->name('mavira.patients.')->group(function (): void {
    Route::post('/{patient}/send', [PatientSendController::class, 'store'])->middleware('throttle:10,1')->name('send');
});
