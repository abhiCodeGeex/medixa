<?php

use App\Http\Controllers\Medixa\PatientDocumentController;
use Illuminate\Support\Facades\Route;

// Patient document repository: full list (filters, pages), upload / delete (download: medixa.patients.sections.download).
Route::middleware('auth')->prefix('/care/patients')->name('medixa.patients.documents.')->group(function (): void {
    Route::get('/{patient}/documents', [PatientDocumentController::class, 'index'])->name('index');
    Route::post('/{patient}/documents', [PatientDocumentController::class, 'store'])
        ->middleware('throttle:30,1')->name('store');
    Route::delete('/{patient}/documents/{index}', [PatientDocumentController::class, 'destroy'])
        ->whereNumber('index')->name('destroy');
});
