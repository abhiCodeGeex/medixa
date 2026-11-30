<?php

use App\Http\Controllers\Medixa\TeamController;
use Illuminate\Support\Facades\Route;

// Medixa team routes - see routes/medixa.php. The organisation ("main site profile") and its
// staff: one invitation with a level 1-4 that applies to every participant of the organisation.

Route::middleware('auth')->prefix('care/team')->name('medixa.team.')->group(function (): void {
    Route::get('/', [TeamController::class, 'index'])->name('index');
    Route::post('/', [TeamController::class, 'store'])->name('store');
    Route::put('/', [TeamController::class, 'update'])->name('update');
    Route::post('/leave', [TeamController::class, 'leave'])->name('leave');
    Route::post('/invitations', [TeamController::class, 'invite'])->name('invitations.store');
    Route::delete('/invitations/{invitation}', [TeamController::class, 'cancelInvitation'])->name('invitations.destroy');
    Route::put('/members/{member}', [TeamController::class, 'updateMember'])->name('members.update');
    Route::delete('/members/{member}', [TeamController::class, 'removeMember'])->name('members.destroy');
});
