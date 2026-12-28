<?php

use App\Http\Controllers\Mavira\AlertController;
use App\Http\Middleware\Mavira\EnsureFeatureEnabled;
use Illuminate\Support\Facades\Route;

// Mavira Health alerts routes - see routes/mavira.php. 404 while config('mavira.features.alerts_page') is off
// (alerts are still sent and listed under the bell: routes/mavira/notifications.php).
// The public "Alert carers" POST lives in routes/mavira/scan.php (no login).

Route::middleware(['auth', EnsureFeatureEnabled::class.':alerts_page'])->group(function (): void {
    Route::get('/care/alerts', [AlertController::class, 'index'])->name('mavira.alerts.index');
    Route::get('/care/alerts/{notification}/open', [AlertController::class, 'open'])->name('mavira.alerts.open');
    Route::post('/care/alerts/{notification}/read', [AlertController::class, 'markRead'])->name('mavira.alerts.read');
    Route::post('/care/alerts/read-all', [AlertController::class, 'markAllRead'])->name('mavira.alerts.read-all');
    Route::put('/care/alerts/preferences', [AlertController::class, 'preferences'])->name('mavira.alerts.preferences');
});
