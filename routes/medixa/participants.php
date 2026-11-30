<?php

use App\Http\Controllers\Medixa\ParticipantController;
use App\Http\Controllers\Medixa\ParticipantPhotoController;
use App\Http\Controllers\Medixa\SectionController;
use App\Http\Controllers\Medixa\SectionSettingsController;
use Illuminate\Support\Facades\Route;

// Medixa participants routes - see routes/medixa.php.
Route::middleware('auth')->prefix('/care/participants')->name('medixa.participants.')->group(function (): void {
    Route::get('/', [ParticipantController::class, 'index'])->name('index');
    Route::get('/create', [ParticipantController::class, 'create'])->name('create');
    Route::post('/', [ParticipantController::class, 'store'])->name('store');
    Route::get('/{participant}', [ParticipantController::class, 'show'])->name('show');
    Route::get('/{participant}/edit', [ParticipantController::class, 'edit'])->name('edit');
    Route::put('/{participant}', [ParticipantController::class, 'update'])->name('update');
    Route::delete('/{participant}', [ParticipantController::class, 'destroy'])->name('destroy');

    Route::get('/{participant}/photo', [ParticipantPhotoController::class, 'show'])->name('photo.show');
    Route::post('/{participant}/photo', [ParticipantPhotoController::class, 'update'])->name('photo.update');
    Route::delete('/{participant}/photo', [ParticipantPhotoController::class, 'destroy'])->name('photo.destroy');

    Route::get('/{participant}/settings', [SectionSettingsController::class, 'edit'])->name('settings');
    Route::put('/{participant}/settings', [SectionSettingsController::class, 'update'])->name('settings.update');

    Route::get('/{participant}/sections/{section}', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('/{participant}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('/{participant}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    Route::post('/{participant}/sections/{section}/toggle', [SectionSettingsController::class, 'toggle'])->name('sections.toggle');
    Route::get('/{participant}/sections/{section}/files/{field}/{index}', [SectionController::class, 'download'])
        ->whereNumber('index')->name('sections.download');
});
