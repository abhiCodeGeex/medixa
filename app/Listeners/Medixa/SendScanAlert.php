<?php

namespace App\Listeners\Medixa;

use App\Events\Medixa\PatientScanned;
use App\Services\Medixa\AlertDispatcher;

class SendScanAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(PatientScanned $event): void
    {
        $this->alerts->scanned($event->patient, $event->user, $event->method);
    }
}
