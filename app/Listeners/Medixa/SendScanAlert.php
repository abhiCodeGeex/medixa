<?php

namespace App\Listeners\Medixa;

use App\Events\Medixa\ParticipantScanned;
use App\Services\Medixa\AlertDispatcher;

class SendScanAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(ParticipantScanned $event): void
    {
        $this->alerts->scanned($event->participant, $event->user, $event->method);
    }
}
