<?php

namespace App\Listeners\Mavira;

use App\Events\Mavira\EmergencyAccessed;
use App\Services\Mavira\AlertDispatcher;

class SendEmergencyAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(EmergencyAccessed $event): void
    {
        if ($event->kind === 'alert') {
            $this->alerts->emergencyAlert($event->patient, $event->message, $event->latitude, $event->longitude);
        } else {
            $this->alerts->emergencyViewed($event->patient, $event->method);
        }
    }
}
