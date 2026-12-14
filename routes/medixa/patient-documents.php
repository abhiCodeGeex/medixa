<?php

use App\Http\Controllers\Medixa\PatientDocumentController;
use Illuminate\Support\Facades\Route;

// Patient document repository: upload / delete (download: medixa.patients.sections.download).
Route::middleware('auth')->prefix('/care/patients')->name('medixa.patients.documents.')->group(function (): void {
    Route::post('/{patient}/documents', [PatientDocumentController::class, 'store'])
        ->middleware('throttle:30,1')->name('store');
    Route::delete('/{patient}/documents/{index}', [PatientDocumentController::class, 'destroy'])
        ->whereNumber('index')->name('destroy');
});
