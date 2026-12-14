<?php

use App\Http\Controllers\Medixa\PatientController;
use App\Http\Controllers\Medixa\PatientPhotoController;
use App\Http\Controllers\Medixa\PatientProfileController;
use App\Http\Controllers\Medixa\PatientAccessController;
use App\Http\Controllers\Medixa\SectionController;
use App\Http\Controllers\Medixa\SectionSettingsController;
use Illuminate\Support\Facades\Route;

// Medixa patients routes - see routes/medixa.php. URLs say "patients"; route names stay
// medixa.patients.* (internal name, docs/owners-patients-spec.md section 5).
Route::middleware('auth')->prefix('/care/patients')->name('medixa.patients.')->group(function (): void {
    Route::get('/', [PatientController::class, 'index'])->name('index');
    Route::get('/create', [PatientController::class, 'create'])->name('create');
    Route::post('/', [PatientController::class, 'store'])->name('store');
    Route::get('/{patient}', [PatientController::class, 'show'])->name('show');
    // Full profile view (owner only): everything about the patient and every action on one page.
    Route::get('/{patient}/full', [PatientProfileController::class, 'show'])->name('full');
    Route::get('/{patient}/edit', [PatientController::class, 'edit'])->name('edit');
    Route::put('/{patient}', [PatientController::class, 'update'])->name('update');
    Route::delete('/{patient}', [PatientController::class, 'destroy'])->name('destroy');

    Route::get('/{patient}/photo', [PatientPhotoController::class, 'show'])->name('photo.show');
    Route::post('/{patient}/photo', [PatientPhotoController::class, 'update'])->name('photo.update');
    Route::delete('/{patient}/photo', [PatientPhotoController::class, 'destroy'])->name('photo.destroy');

    // Access & Permissions panel (owner only): role and Edit Profile per assigned user.
    Route::post('/{patient}/access', [PatientAccessController::class, 'store'])->middleware('throttle:30,1')->name('access.store');
    Route::put('/{patient}/access/{user}', [PatientAccessController::class, 'update'])->whereNumber('user')->name('access.update');
    Route::delete('/{patient}/access/{user}', [PatientAccessController::class, 'destroy'])->whereNumber('user')->name('access.destroy');

    Route::get('/{patient}/settings', [SectionSettingsController::class, 'edit'])->name('settings');
    // Section ticks (Show / Public / Family / Carer / Doctor), owner only.
    Route::put('/{patient}/settings', [SectionSettingsController::class, 'update'])->name('settings.update');

    Route::get('/{patient}/sections/{section}', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('/{patient}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('/{patient}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    Route::post('/{patient}/sections/{section}/toggle', [SectionSettingsController::class, 'toggle'])->name('sections.toggle');
    Route::get('/{patient}/sections/{section}/files/{field}/{index}', [SectionController::class, 'download'])
        ->whereNumber('index')->name('sections.download');
});
