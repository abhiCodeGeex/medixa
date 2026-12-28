<?php

use App\Http\Controllers\Mavira\NotificationController;
use Illuminate\Support\Facades\Route;

// Mavira Health notifications routes - see routes/mavira.php. The bell at the top right of every care
// page and the full list (section changes such as Red Alerts, scan / emergency alerts).

Route::middleware('auth')->group(function (): void {
    Route::get('/care/notifications', [NotificationController::class, 'index'])->name('mavira.notifications.index');
    Route::get('/care/notifications/{notification}/open', [NotificationController::class, 'open'])->name('mavira.notifications.open');
    Route::post('/care/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('mavira.notifications.read-all');
});
