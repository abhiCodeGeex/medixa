<?php

use App\Console\Commands\SendAccountExpiryNotices;
use App\Console\Commands\SendExpiryNotifications;
use App\Console\Commands\SendParticipantReminders;
use App\Console\Commands\SendVocDocumentExpiryNotifications;
use App\Console\Commands\SyncNewFromLive;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(SendExpiryNotifications::class)->dailyAt('06:00');
Schedule::command(SendAccountExpiryNotices::class)->dailyAt('06:15');
Schedule::command(SendParticipantReminders::class)->dailyAt('07:00');
Schedule::command(SendVocDocumentExpiryNotifications::class)->dailyAt('06:30');
// New rows from the live (legacy) database, converted as the import did. Midnight, app timezone.
// Paused unless SCANLINK_LIVE_SYNC_ENABLED=true (no network access to the live DB).
Schedule::command(SyncNewFromLive::class)->dailyAt('00:00')
    ->when(fn (): bool => (bool) config('scanlink.live_sync_enabled'))
    ->withoutOverlapping(180)
    ->appendOutputTo(storage_path('logs/live-sync.log'));
