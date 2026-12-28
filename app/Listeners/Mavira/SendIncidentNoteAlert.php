<?php

namespace App\Listeners\Mavira;

use App\Events\Mavira\CareNoteAdded;
use App\Services\Mavira\AlertDispatcher;

class SendIncidentNoteAlert
{
    public function __construct(private readonly AlertDispatcher $alerts) {}

    public function handle(CareNoteAdded $event): void
    {
        $this->alerts->incidentNote($event->note);
    }
}
