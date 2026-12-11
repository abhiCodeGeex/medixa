<?php

use App\Http\Controllers\Medixa\ParticipantController;
use App\Http\Controllers\Medixa\ParticipantPhotoController;
use App\Http\Controllers\Medixa\ParticipantProfileController;
use App\Http\Controllers\Medixa\PatientAccessController;
use App\Http\Controllers\Medixa\SectionController;
use App\Http\Controllers\Medixa\SectionSettingsController;
use Illuminate\Support\Facades\Route;

// Medixa patients routes - see routes/medixa.php. URLs say "patients"; route names stay
// medixa.participants.* (internal name, docs/owners-patients-spec.md section 5).
Route::middleware('auth')->prefix('/care/patients')->name('medixa.participants.')->group(function (): void {
    Route::get('/', [ParticipantController::class, 'index'])->name('index');
    Route::get('/create', [ParticipantController::class, 'create'])->name('create');
    Route::post('/', [ParticipantController::class, 'store'])->name('store');
    Route::get('/{participant}', [ParticipantController::class, 'show'])->name('show');
    // Full profile view (owner only): everything about the patient and every action on one page.
    Route::get('/{participant}/full', [ParticipantProfileController::class, 'show'])->name('full');
    Route::get('/{participant}/edit', [ParticipantController::class, 'edit'])->name('edit');
    Route::put('/{participant}', [ParticipantController::class, 'update'])->name('update');
    Route::delete('/{participant}', [ParticipantController::class, 'destroy'])->name('destroy');

    Route::get('/{participant}/photo', [ParticipantPhotoController::class, 'show'])->name('photo.show');
    Route::post('/{participant}/photo', [ParticipantPhotoController::class, 'update'])->name('photo.update');
    Route::delete('/{participant}/photo', [ParticipantPhotoController::class, 'destroy'])->name('photo.destroy');

    // Access & Permissions panel (owner only): role and Edit Profile per assigned user.
    Route::post('/{participant}/access', [PatientAccessController::class, 'store'])->middleware('throttle:30,1')->name('access.store');
    Route::put('/{participant}/access/{user}', [PatientAccessController::class, 'update'])->whereNumber('user')->name('access.update');
    Route::delete('/{participant}/access/{user}', [PatientAccessController::class, 'destroy'])->whereNumber('user')->name('access.destroy');

    Route::get('/{participant}/settings', [SectionSettingsController::class, 'edit'])->name('settings');
    // Section ticks (Show / Public / Family / Carer / Doctor), owner only.
    Route::put('/{participant}/settings', [SectionSettingsController::class, 'update'])->name('settings.update');

    Route::get('/{participant}/sections/{section}', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('/{participant}/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('/{participant}/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');
    Route::post('/{participant}/sections/{section}/toggle', [SectionSettingsController::class, 'toggle'])->name('sections.toggle');
    Route::get('/{participant}/sections/{section}/files/{field}/{index}', [SectionController::class, 'download'])
        ->whereNumber('index')->name('sections.download');
});

// Old addresses: /care/participants/... -> /care/patients/... (permanent). GET 301; other methods
// 308 so a form posted from an old page keeps its method and body.
Route::any('/care/participants/{path?}', function (\Illuminate\Http\Request $request, ?string $path = null) {
    $target = '/care/patients'.($path !== null && $path !== '' ? '/'.$path : '');
    $query = $request->getQueryString();

    return redirect($target.($query ? '?'.$query : ''), $request->isMethod('GET') || $request->isMethod('HEAD') ? 301 : 308);
})->where('path', '.*')->name('medixa.participants.legacy');
