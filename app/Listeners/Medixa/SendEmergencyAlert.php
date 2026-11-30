<?php

namespace App\Listeners\Medixa;

use App\Events\Medixa\EmergencyAccessed;
use App\Services\Medixa\AlertDispatcher;

class SendEmergencyAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(EmergencyAccessed $event): void
    {
        if ($event->kind === 'alert') {
            $this->alerts->emergencyAlert($event->participant, $event->message, $event->latitude, $event->longitude);
        } else {
            $this->alerts->emergencyViewed($event->participant, $event->method);
        }
    }
}
