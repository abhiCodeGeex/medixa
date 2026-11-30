<?php

use App\Http\Controllers\Medixa\CareNoteController;
use App\Http\Controllers\Medixa\DashboardController;
use App\Http\Controllers\Medixa\ReportController;
use App\Http\Controllers\Medixa\SettingsController;
use Illuminate\Support\Facades\Route;

// Medixa dashboard routes - see routes/medixa.php.
// Dashboard, care notes, reports (audit log) and the user's own settings.

Route::middleware('auth')->group(function (): void {
    Route::get('/care', DashboardController::class)->name('medixa.dashboard');

    Route::get('/care/care-notes', [CareNoteController::class, 'all'])->name('medixa.care-notes.index');
    Route::get('/care/participants/{participant}/notes', [CareNoteController::class, 'index'])->name('medixa.participants.notes.index');
    Route::post('/care/participants/{participant}/notes', [CareNoteController::class, 'store'])->name('medixa.participants.notes.store');
    Route::get('/care/participants/{participant}/notes/{note}/edit', [CareNoteController::class, 'edit'])->whereNumber('note')->name('medixa.participants.notes.edit');
    Route::put('/care/participants/{participant}/notes/{note}', [CareNoteController::class, 'update'])->whereNumber('note')->name('medixa.participants.notes.update');
    Route::delete('/care/participants/{participant}/notes/{note}', [CareNoteController::class, 'destroy'])->whereNumber('note')->name('medixa.participants.notes.destroy');

    Route::get('/care/reports', [ReportController::class, 'index'])->name('medixa.reports.index');
    Route::get('/care/reports/export', [ReportController::class, 'export'])->name('medixa.reports.export');

    Route::get('/care/settings', [SettingsController::class, 'show'])->name('medixa.settings');
    Route::put('/care/settings/profile', [SettingsController::class, 'updateProfile'])->name('medixa.settings.profile');
    Route::put('/care/settings/password', [SettingsController::class, 'updatePassword'])->name('medixa.settings.password');
});
