<?php

use App\Http\Controllers\Mavira\CareNoteController;
use App\Http\Controllers\Mavira\DashboardController;
use App\Http\Controllers\Mavira\ReportController;
use App\Http\Controllers\Mavira\SettingsController;
use Illuminate\Support\Facades\Route;

// Mavira Health dashboard routes - see routes/mavira.php.
// Dashboard, care notes, reports (audit log) and the user's own settings.

Route::middleware('auth')->group(function (): void {
    Route::get('/care', DashboardController::class)->name('mavira.dashboard');

    Route::get('/care/care-notes', [CareNoteController::class, 'all'])->name('mavira.care-notes.index');
    Route::get('/care/patients/{patient}/notes', [CareNoteController::class, 'index'])->name('mavira.patients.notes.index');
    Route::post('/care/patients/{patient}/notes', [CareNoteController::class, 'store'])->name('mavira.patients.notes.store');
    Route::get('/care/patients/{patient}/notes/{note}/edit', [CareNoteController::class, 'edit'])->whereNumber('note')->name('mavira.patients.notes.edit');
    Route::put('/care/patients/{patient}/notes/{note}', [CareNoteController::class, 'update'])->whereNumber('note')->name('mavira.patients.notes.update');
    Route::delete('/care/patients/{patient}/notes/{note}', [CareNoteController::class, 'destroy'])->whereNumber('note')->name('mavira.patients.notes.destroy');

    Route::get('/care/reports', [ReportController::class, 'index'])->name('mavira.reports.index');
    Route::get('/care/reports/export', [ReportController::class, 'export'])->name('mavira.reports.export');

    Route::get('/care/settings', [SettingsController::class, 'show'])->name('mavira.settings');
    Route::put('/care/settings/profile', [SettingsController::class, 'updateProfile'])->name('mavira.settings.profile');
    Route::put('/care/settings/password', [SettingsController::class, 'updatePassword'])->name('mavira.settings.password');
});
