<?php

use App\Http\Controllers\Medixa\AlertController;
use Illuminate\Support\Facades\Route;

// Medixa alerts routes - see routes/medixa.php.
// The public "Alert carers" POST lives in routes/medixa/scan.php (no login).

Route::middleware('auth')->group(function (): void {
    Route::get('/care/alerts', [AlertController::class, 'index'])->name('medixa.alerts.index');
    Route::get('/care/alerts/{notification}/open', [AlertController::class, 'open'])->name('medixa.alerts.open');
    Route::post('/care/alerts/{notification}/read', [AlertController::class, 'markRead'])->name('medixa.alerts.read');
    Route::post('/care/alerts/read-all', [AlertController::class, 'markAllRead'])->name('medixa.alerts.read-all');
    Route::put('/care/alerts/preferences', [AlertController::class, 'preferences'])->name('medixa.alerts.preferences');
});
