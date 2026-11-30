<?php

namespace App\Listeners\Medixa;

use App\Events\Medixa\CareNoteAdded;
use App\Services\Medixa\AlertDispatcher;

class SendIncidentNoteAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(CareNoteAdded $event): void
    {
        $this->alerts->incidentNote($event->note);
    }
}
