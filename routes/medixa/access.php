<?php

use App\Http\Controllers\Medixa\AccessController;
use App\Http\Controllers\Medixa\InvitationController;
use Illuminate\Support\Facades\Route;

// Medixa access routes - see routes/medixa.php.

Route::middleware('auth')->prefix('care')->name('medixa.')->group(function (): void {
    Route::get('/access', [AccessController::class, 'index'])->name('access.index');
    Route::get('/participants/{participant}/access', [AccessController::class, 'show'])->name('participants.access.index');
    Route::put('/participants/{participant}/access/{access}', [AccessController::class, 'update'])->name('participants.access.update');
    Route::delete('/participants/{participant}/access/{access}', [AccessController::class, 'destroy'])->name('participants.access.destroy');
    Route::post('/participants/{participant}/invitations', [InvitationController::class, 'store'])->name('participants.invitations.store');
    Route::delete('/participants/{participant}/invitations/{invitation}', [InvitationController::class, 'destroy'])->name('participants.invitations.destroy');
    Route::post('/invitations/{token}/accept', [InvitationController::class, 'accept'])->name('invitations.accept');
});

Route::get('/care/invitations/{token}', [InvitationController::class, 'show'])->name('medixa.invitations.show');
