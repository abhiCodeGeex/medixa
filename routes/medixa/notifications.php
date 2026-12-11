<?php

use App\Http\Controllers\Medixa\NotificationController;
use Illuminate\Support\Facades\Route;

// Medixa notifications routes - see routes/medixa.php. The bell at the top right of every care
// page and the full list (section changes such as Red Alerts, scan / emergency alerts).

Route::middleware('auth')->group(function (): void {
    Route::get('/care/notifications', [NotificationController::class, 'index'])->name('medixa.notifications.index');
    Route::get('/care/notifications/{notification}/open', [NotificationController::class, 'open'])->name('medixa.notifications.open');
    Route::post('/care/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('medixa.notifications.read-all');
});
