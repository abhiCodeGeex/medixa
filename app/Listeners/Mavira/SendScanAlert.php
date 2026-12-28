<?php

namespace App\Listeners\Mavira;

use App\Events\Mavira\PatientScanned;
use App\Services\Mavira\AlertDispatcher;

class SendScanAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(PatientScanned $event): void
    {
        $this->alerts->scanned($event->patient, $event->user, $event->method);
    }
}
